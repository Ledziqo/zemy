<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function index()
    {
        $restaurants = Restaurant::with(['subscriptions' => function ($q) { $q->latest('starts_at'); }])->orderBy('name')->get();

        $summary = [
            'total' => $restaurants->count(),
            'active' => 0,
            'expiring' => 0,
            'expired' => 0,
            'unpaid' => 0,
        ];

        $rows = $restaurants->map(function ($restaurant) use (&$summary) {
            $sub = $restaurant->latestSubscription();
            $daysLeft = $sub?->daysRemaining();

            if (! $sub) {
                return (object) [
                    'restaurant' => $restaurant, 'subscription' => null, 'daysLeft' => null,
                    'statusLabel' => 'No subscription', 'statusColor' => 'border-zem-border text-zem-muted',
                ];
            }

            $isExpired = $sub->isExpired();
            $isExpiring = $daysLeft !== null && $daysLeft >= -(Subscription::PAYMENT_GRACE_DAYS - 1) && $daysLeft <= Subscription::PAYMENT_GRACE_DAYS;

            if ($isExpired) { $summary['expired']++; }
            elseif ($sub->status === 'unpaid') { $summary['unpaid']++; }
            elseif ($isExpiring) { $summary['expiring']++; }
            else { $summary['active']++; }

            $color = $isExpired ? 'bg-red-100 text-red-700 border-red-300'
                : ($isExpiring ? 'bg-zem-gold/20 text-zem-gold border-zem-gold/40'
                : ($sub->status === 'unpaid' ? 'bg-red-100 text-red-700 border-red-300'
                : 'bg-green-100 text-green-700 border-green-300'));

            $label = $sub->isInPaymentGrace() ? 'Payment due — grace until '.$sub->graceEndsAt()->format('M j') : ($isExpired ? 'Suspended' : ($isExpiring ? $daysLeft . ' days left' : ($sub->status === 'unpaid' ? 'Unpaid' : 'Active')));

            return (object) [
                'restaurant' => $restaurant, 'subscription' => $sub, 'daysLeft' => $daysLeft,
                'statusLabel' => $label, 'statusColor' => $color,
            ];
        });

        return view('admin.payments.index', ['rows' => $rows, 'summary' => $summary]);
    }

    public function settings()
    {
        $settings = \App\Support\SubscriptionPaymentSettings::all();
        return view('admin.payments.settings', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $data=$request->validate([
            'methods_present'=>['required','accepted'],
            'methods'=>['sometimes','array','max:30'],
            'methods.*'=>['array:id,name,account,account_name,image,image_size,remove_image'],
            'methods.*.id'=>['nullable','string','max:100'],
            'methods.*.name'=>['required','string','max:100'],
            'methods.*.account'=>['required','string','max:255'],
            'methods.*.account_name'=>['nullable','string','max:255'],
            'methods.*.image_size'=>['nullable','integer','min:32','max:160'],
            'methods.*.image'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:2048'],
            'methods.*.remove_image'=>['nullable','boolean'],
            'telegram'=>['required','string','max:255'],
        ]);
        $existing=collect(\App\Support\SubscriptionPaymentSettings::all()['methods'])->keyBy('id');
        $methods=[];$seen=[];
        foreach ($data['methods']??[] as $index=>$method) {
            $id=$method['id']??null;
            if ($id && (!$existing->has($id)||isset($seen[$id]))) throw \Illuminate\Validation\ValidationException::withMessages(['methods'=>'An existing payment method is invalid or repeated. Reload and try again.']);
            $id=$id ?: (string) \Illuminate\Support\Str::uuid();$seen[$id]=true;
            $image=($method['remove_image']??false) ? null : ($existing->get($id)['image_path']??null);
            if ($request->hasFile("methods.$index.image")) $image=\App\Support\ImageOptimizer::storeUpload($request->file("methods.$index.image"),'subscription-payment-methods',1200,90);
            $methods[]=['id'=>$id,'name'=>$method['name'],'account'=>$method['account'],'account_name'=>trim($method['account_name']??''),'image_path'=>$image,'image_size'=>(int)($method['image_size']??64)];
        }
        \App\Support\SubscriptionPaymentSettings::save(['methods'=>$methods,'telegram'=>$data['telegram']]);
        return back()->with('success','Payment settings saved.');
    }

    public function markPaid(Request $request, Subscription $subscription)
    {
        $data = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:255'],
            'extend_days' => ['nullable', 'integer', 'min:30', 'max:3600', 'multiple_of:30'],
            'renew_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'custom_ends_at' => ['nullable', 'date', 'after:today'],
        ]);

        if (!empty($data['custom_ends_at'])) {
            $nextDue = Subscription::monthlyDueDate($data['custom_ends_at']);
        } else {
            // Old cached forms can still submit +30/+60 days. Convert these to
            // calendar months; never let day arithmetic move billing off the 1st.
            $months = (int) ($data['renew_months'] ?? (isset($data['extend_days']) ? (int) ceil($data['extend_days'] / 30) : 1));
            $due = $subscription->paymentDueAt();
            $base = $due && $due->greaterThan(today()) ? $due : today()->startOfMonth();
            $nextDue = $base->copy()->addMonthsNoOverflow($months);
        }

        $subscription->update([
            'status' => 'active',
            'ends_at' => $nextDue->toDateString(),
            'payment_method' => $data['payment_method'] ?? $subscription->payment_method,
        ]);

        if (Schema::hasColumn('restaurants', 'dashboard_access_status')) {
            $subscription->restaurant->update(['dashboard_access_status' => 'active']);
        }

        return back()->with('success', 'Payment verified. Next payment due '.$nextDue->format('M j, Y').'. Access is restored immediately.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Support\SubscriptionPaymentSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $restaurants = Restaurant::with(['subscriptions' => fn ($query) => $query->latest('starts_at')->latest('id')])
            ->orderBy('name')->orderBy('id')->get();
        $rows = $restaurants->map(function (Restaurant $restaurant) {
            $subscription = $restaurant->subscriptions->first();
            $status = $subscription?->effectiveStatus() ?? 'no_plan';
            if ($status === 'active' && $subscription->daysRemaining() !== null && $subscription->daysRemaining() <= 7) {
                $status = 'upcoming';
            }

            return (object) compact('restaurant', 'subscription', 'status');
        });

        $statuses = [
            'payment_due' => 'In grace period',
            'unpaid' => 'Unpaid',
            'expired' => 'Overdue',
            'upcoming' => 'Due within 7 days',
            'active' => 'Active',
            'trial' => 'Trial',
            'cancelled' => 'Cancelled',
            'no_plan' => 'No subscription',
        ];
        $filter = $request->query('status');
        $filter = is_string($filter) && (isset($statuses[$filter]) || $filter === 'attention') ? $filter : '';
        $search = $request->query('q');
        $search = is_string($search) ? trim(substr($search, 0, 150)) : '';
        $attention = ['payment_due', 'unpaid', 'expired'];
        $counts = $rows->countBy('status');
        $statusOrder = array_flip(array_keys($statuses));
        $filteredRows = $rows->filter(fn ($row) =>
            ($search === '' || str_contains(mb_strtolower($row->restaurant->name), mb_strtolower($search)))
            && ($filter === '' || ($filter === 'attention' ? in_array($row->status, $attention, true) : $row->status === $filter))
        )->sortBy([
            fn ($a, $b) => ($statusOrder[$a->status] ?? PHP_INT_MAX)
                <=> ($statusOrder[$b->status] ?? PHP_INT_MAX),
            fn ($a, $b) => ($a->subscription?->paymentDueAt()?->timestamp ?? PHP_INT_MAX)
                <=> ($b->subscription?->paymentDueAt()?->timestamp ?? PHP_INT_MAX),
        ])->values();

        return view('admin.payments.index', [
            'rows' => $filteredRows,
            'restaurants' => $restaurants,
            'statuses' => $statuses,
            'search' => $search,
            'filter' => $filter,
            'counts' => $counts,
            'attentionCount' => $counts->only($attention)->sum(),
            'paymentMethods' => SubscriptionPaymentSettings::methodNames(),
        ]);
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
            'submission_id' => ['nullable', 'uuid'],
            'extend_days' => ['nullable', 'integer', 'min:30', 'max:3600', 'multiple_of:30'],
            'renew_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'custom_ends_at' => ['nullable', 'date', 'after:today'],
        ]);

        $canRestoreAccess = Schema::hasColumn('restaurants', 'dashboard_access_status');
        $nextDue = DB::transaction(function () use ($subscription, $data, $canRestoreAccess) {
            $subscription = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $submissionId = $data['submission_id'] ?? null;
            if ($submissionId) {
                $record = DB::table('subscription_payment_records')->where('submission_id', $submissionId)->first();
                if ($record) {
                    abort_unless((int) $record->subscription_id === $subscription->id, 409);

                    return Subscription::monthlyDueDate($record->next_payment_due);
                }
            }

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

            DB::table('subscription_payment_records')->insert([
                'restaurant_id' => $subscription->restaurant_id,
                'subscription_id' => $subscription->id,
                'payment_method' => $data['payment_method'] ?? null,
                'next_payment_due' => $nextDue->toDateString(),
                'verified_at' => now(),
                'submission_id' => $submissionId,
            ]);

            if ($canRestoreAccess) {
                $subscription->restaurant->update(['dashboard_access_status' => 'active']);
            }

            return $nextDue;
        }, 3);

        return back()->with('success', 'Payment verified. Next payment due '.$nextDue->format('M j, Y').'. Access is restored immediately.');
    }
}

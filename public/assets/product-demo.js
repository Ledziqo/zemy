/* A browser-only product walkthrough. No accounts, API calls, payments or real orders. */
function zemtabDemo() {
    return {
        venue: 'hotel', view: 'room', category: 'all', search: '', cart: [], order: null,
        roomUnlocked: false, roomCode: '', doNotDisturb: false,
        guestRequests: [], selectedService: '', serviceNote: '', serviceQuantity: 1, preferredTime: '',
        unlockRoom() {
            this.roomUnlocked = this.roomCode.trim() === '20402040';
            this.message = this.roomUnlocked ? 'Room 204 is unlocked.' : 'Use the sample room code shown below.';
        },
        sendGuestRequest() {
            if (!this.roomUnlocked || !this.selectedService) return;
            const department = this.selectedService === 'Report a problem' ? 'Maintenance' : 'Housekeeping';
            const quantity = this.selectedService === 'Extra towels' ? String(Math.max(1, Math.min(10, Number(this.serviceQuantity) || 1))) : '';
            this.guestRequests.unshift({
                id: Date.now(), service: this.selectedService, department, quantity,
                note: this.serviceNote.trim().slice(0, 250), preferredTime: this.preferredTime, completed: false,
            });
            this.selectedService = ''; this.serviceNote = ''; this.serviceQuantity = 1; this.preferredTime = '';
            this.message = 'Request sent. Open Guest Requests to see it on the staff side.';
        },
        selectedItem: null, selectedPayment: null,
        paymentMethods: [
            { name: 'Telebirr', logo: 'telebirr.png', account: '09XX XXX XXX', details: 'Mobile wallet transfer' },
            { name: 'CBE', logo: 'cbe.png', account: '1000 XXXX XXXX', details: 'Commercial Bank of Ethiopia transfer' },
            { name: 'Awash Bank', logo: 'awash.jpg', account: 'XXXX XXXX XXXX', details: 'Bank transfer' },
            { name: 'Cash', account: null, details: 'In a live venue, pay cash to a staff member.' },
        ],
        request: '', message: '', note: '',
        sampleOrders: [], sampleRequests: [],
        init() { this.seedBoard(); },
        menu: [
            { id: 1, name: 'House pizza', description: 'Tomato, mozzarella and fresh basil.', price: 420, category: 'food', image: 'tulip-pizza.webp' },
            { id: 2, name: 'Banana cake', description: 'A soft slice, baked for a sweet break.', price: 160, category: 'food', image: 'tulip-banana-cake.webp' },
            { id: 3, name: 'Ethiopian coffee', description: 'Freshly brewed, served hot.', price: 80, category: 'drinks', image: 'tulip-traditional-coffee.webp' },
            { id: 4, name: 'Avocado juice', description: 'Smooth, refreshing and made to order.', price: 150, category: 'drinks', image: 'tulip-avocado-juice.webp' },
            { id: 5, name: 'Margherita pizza', description: 'Tomato sauce, mozzarella and basil.', price: 390, category: 'food', image: '../uploads/menu-items/optimized/tulip-margarita-pizza.webp' },
            { id: 6, name: 'Four seasons pizza', description: 'Four toppings on a crisp, oven-baked crust.', price: 520, category: 'food', image: '../uploads/menu-items/optimized/tulip-four-season-pizza.webp' },
            { id: 7, name: 'Vegetarian pizza', description: 'Roasted vegetables and melted mozzarella.', price: 450, category: 'food', image: '../uploads/menu-items/optimized/tulip-vegetarian-pizza.webp' },
            { id: 8, name: 'Carrot cake', description: 'Spiced carrot cake with a soft crumb.', price: 180, category: 'food', image: '../uploads/menu-items/optimized/tulip-carrot-cake.webp' },
            { id: 9, name: 'Cookies', description: 'A plate of freshly baked cookies.', price: 120, category: 'food', image: '../uploads/menu-items/optimized/tulip-cookies.webp' },
            { id: 10, name: 'Torta cake', description: 'A slice of layered cake.', price: 200, category: 'food', image: '../uploads/menu-items/optimized/tulip-torta-cake.webp' },
            { id: 11, name: 'Cappuccino', description: 'Espresso with milk and a thick layer of foam.', price: 125, category: 'drinks', image: '../uploads/menu-items/optimized/tulip-cappuccino.webp' },
            { id: 12, name: 'Café latte', description: 'Espresso and steamed milk.', price: 130, category: 'drinks', image: '../uploads/menu-items/optimized/tulip-cafe-latte.webp' },
            { id: 13, name: 'Double espresso', description: 'Two shots of espresso.', price: 110, category: 'drinks', image: '../uploads/menu-items/optimized/tulip-double-espresso.webp' },
            { id: 14, name: 'Tea with honey', description: 'Hot tea served with honey.', price: 95, category: 'drinks', image: '../uploads/menu-items/optimized/tulip-tea-with-honey.webp' },
        ],
        seedBoard() {
            const places = this.venue === 'hotel' ? ['Room 307', 'Room 105', 'Room 412'] : ['Table 3', 'Table 2', 'Table 5'];
            this.sampleOrders = [
                { id: 1041, place: places[0], status: 'preparing', age: '2 min ago', items: [[5, 1], [11, 2]] },
                { id: 1040, place: places[1], status: 'new', age: '4 min ago', items: [[8, 2], [3, 2]] },
                { id: 1039, place: places[2], status: 'paid', age: '9 min ago', items: [[7, 1], [4, 1]] },
            ].map(order => ({
                ...order, items: order.items.map(([id, quantity]) => ({...this.menu.find(item => item.id === id), quantity})),
            }));
            this.sampleRequests = [
                { id: 1, place: places[0], label: this.venue === 'hotel' ? 'Call Staff' : 'Call Waiter' },
                { id: 2, place: places[2], label: 'Request Bill' },
            ];
        },
        get activeCount() { return this.sampleOrders.filter(order => order.status !== 'paid').length + Number(!!this.order && this.order.status !== 'paid'); },
        get completedCount() { return this.sampleOrders.filter(order => order.status === 'paid').length + Number(this.order?.status === 'paid'); },
        sampleTotal(order) { return order.items.reduce((sum, item) => sum + item.quantity * item.price, 0); },
        advanceSample(order) { order.status = ({new: 'preparing', preparing: 'paid'})[order.status] || order.status; },
        get place() { return this.venue === 'hotel' ? 'Room 204' : 'Table 7'; },
        get visibleMenu() { const query = this.search.trim().toLowerCase();
            return this.menu.filter(item => (this.category === 'all' || item.category === this.category)
                && (item.name + ' ' + item.description).toLowerCase().includes(query)); },
        get count() { return this.cart.reduce((sum, item) => sum + item.quantity, 0); },
        get total() { return this.cart.reduce((sum, item) => sum + item.price * item.quantity, 0); },
        get nextAction() { return ({new: 'Confirm order', confirmed: 'Start preparing', preparing: 'Mark served', served: 'Record cash payment'})[this.order?.status] || ''; },
        get statusLabel() { return ({new: 'Awaiting confirmation', confirmed: 'Confirmed', preparing: 'Preparing', served: 'Served', paid: 'Paid · complete'})[this.order?.status] || ''; },
        money(value) { return new Intl.NumberFormat('en-US', {maximumFractionDigits: 2}).format(value) + ' ETB'; },
        quantity(id) { return this.cart.find(item => item.id === id)?.quantity || 0; },
        add(id) {
            const source = this.menu.find(item => item.id === id);
            if (!source) return;
            const row = this.cart.find(item => item.id === id);
            if (row) { if (row.quantity < 10) row.quantity++; }
            else this.cart.push({...source, quantity: 1});
            this.message = source.name + ' added to your demo order.';
        },
        remove(id) {
            const row = this.cart.find(item => item.id === id);
            if (!row) return;
            row.quantity--;
            this.cart = this.cart.filter(item => item.quantity > 0);
        },
        submit() {
            if (!this.roomUnlocked || !this.cart.length || this.order) return;
            this.order = { id: 1042, place: this.place, items: this.cart.map(item => ({...item})), total: this.total, note: this.note.trim().slice(0, 160), status: 'new' };
            this.cart = []; this.note = ''; this.view = 'staff';
            this.message = 'Demo order sent. You are now seeing the staff view. Confirm the order to continue.';
        },
        advance() {
            if (!this.order) return;
            const next = {new: 'confirmed', confirmed: 'preparing', preparing: 'served', served: 'paid'}[this.order.status];
            if (!next) return;
            this.order.status = next;
            this.message = next === 'paid' ? 'Demo complete. No payment was taken.' : 'Demo order updated: ' + this.statusLabel + '.';
        },
        callStaff() { this.request = this.place + ' · ' + (this.venue === 'hotel' ? 'Guest requests assistance' : 'Guest called the waiter'); this.message = 'Demo request sent. Open Staff view to see it.'; },
        requestBill() {
            this.request = this.place + ' · Requested the bill';
            this.message = 'Demo bill request sent. Open Staff view to see it.';
        },
        completeRequest() { this.request = ''; this.message = 'Demo service request completed.'; },
        reset(venue = this.venue) { this.venue = venue; this.view = 'room'; this.roomUnlocked = false; this.roomCode = ''; this.doNotDisturb = false; this.guestRequests = []; this.selectedService = ''; this.serviceNote = ''; this.serviceQuantity = 1; this.preferredTime = ''; this.category = 'all'; this.search = ''; this.selectedItem = null; this.cart = []; this.order = null; this.request = ''; this.note = ''; this.seedBoard(); this.message = 'Demo reset.'; },
    };
}
if (typeof module !== 'undefined' && module.exports) module.exports = zemtabDemo;

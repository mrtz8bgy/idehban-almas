<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Requirement;
use App\Models\Ticket;
use App\Services\Support\TicketService;
use Illuminate\View\View;

/**
 * پنل مشتری — فقط داده خودِ مشتری (اتصال users ↔ customers.user_id)
 * محدوده افقی: همه کوئری‌ها با customer_id پرونده متصل به کاربر جاری.
 */
class PortalController extends Controller
{
    /** پرونده مشتری متصل — در صورت نبود ۴۰۳ */
    protected function myCustomer(): Customer
    {
        $customer = app(TicketService::class)->customerOf(auth()->user());
        abort_if(! $customer, 403, 'حساب شما به پرونده مشتری متصل نیست.');

        return $customer;
    }

    public function dashboard(): View
    {
        $customer = $this->myCustomer();

        $stats = [
            'orders'       => Order::where('customer_id', $customer->id)->count(),
            'activeOrders' => Order::where('customer_id', $customer->id)->whereNotIn('status', ['delivered', 'canceled', 'lost'])->count(),
            'contracts'    => Contract::where('customer_id', $customer->id)->count(),
            'paidTotal'    => (int) Payment::whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
                ->where('status', 'confirmed')->sum('amount'),
            'openTickets'  => Ticket::where('customer_id', $customer->id)
                ->whereNotIn('status', ['resolved', 'closed'])->count(),
            'requirements' => Requirement::where('customer_id', $customer->id)
                ->whereNotIn('status', ['delivered', 'rejected'])->count(),
        ];

        $orders = Order::where('customer_id', $customer->id)->latest('id')->take(5)->get();
        $tickets = Ticket::where('customer_id', $customer->id)->latest('id')->take(5)->get();
        $requirements = Requirement::where('customer_id', $customer->id)->latest('id')->take(5)->get();

        return view('portal.dashboard', [
            'customer'     => $customer,
            'stats'        => $stats,
            'orders'       => $orders,
            'tickets'      => $tickets,
            'requirements' => $requirements,
        ]);
    }

    public function orders(): View
    {
        $customer = $this->myCustomer();
        $orders = Order::where('customer_id', $customer->id)->with('items')->orderByDesc('id')->paginate(15);

        return view('portal.orders', ['customer' => $customer, 'orders' => $orders]);
    }

    public function contracts(): View
    {
        $customer = $this->myCustomer();
        $contracts = Contract::where('customer_id', $customer->id)->with('items')->orderByDesc('id')->paginate(15);

        return view('portal.contracts', ['customer' => $customer, 'contracts' => $contracts]);
    }

    public function payments(): View
    {
        $customer = $this->myCustomer();
        $payments = Payment::whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
            ->with('order:id,code,customer_id')
            ->orderByDesc('id')->paginate(15);

        return view('portal.payments', ['customer' => $customer, 'payments' => $payments]);
    }

    public function profile(): View
    {
        $customer = $this->myCustomer();

        return view('portal.profile', ['customer' => $customer, 'user' => auth()->user()]);
    }
}

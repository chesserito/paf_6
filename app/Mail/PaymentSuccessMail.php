<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking;
use App\Models\Order;
use App\Models\User;

class PaymentSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public User  $user;
    public array $items;   // renglones: qty, desc, unit_price, line_total
    public array $totals;  // subtotal, discount, tax, shipping, total
    public string $trackingUrl;
    public string $emailId;

    public function __construct(Order $order, User $user, array $items, array $totals)
    {
        $this->order  = $order;
        $this->user   = $user;
        $this->items  = $items;
        $this->totals = $totals;

        $this->emailId     = uniqid('psm_', true);
        $this->trackingUrl = url('/track-email');

        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'payment_success', 
            'sent_at'    => now(),
        ]);
    }

    public function build()
    {
        return $this->subject('¡Venta realizada desde el portal PAF!')
            ->view('emails.payment_success')
            ->with([
                'orderId'      => $this->order->id,
                'paypalOrder'  => $this->order->paypal_order_id,
                'codeCoupon'   => $this->order->code_coupon,
                'salesMan'     => optional(optional($this->order)->coupon)->salesman ?? null, // si lo ocupas
                'totalPaid'    => $this->order->total_paid,
                'status'       => $this->order->status,
                'trackingUrl'  => $this->trackingUrl,
                'emailId'      => $this->emailId,
                'email'        => $this->user->email,

                // Nuevos:
                'buyerName'    => $this->user->name,
                'items'        => $this->items,
                'totals'       => $this->totals,
            ]);
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use App\Models\User;

class PurchaseConsolidatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public User  $user;
    public array $items;
    public array $totals;
    public ?array $subscriptionDetails;
    public ?array $subscriptionActivation;
    public array $magazineActivations;

    public function __construct(
        Order $order,
        User $user,
        array $items,
        array $totals,
        ?array $subscriptionDetails,
        ?array $subscriptionActivation,
        array $magazineActivations
    ) {
        $this->order = $order;
        $this->user  = $user;
        $this->items = $items;
        $this->totals = $totals;
        $this->subscriptionDetails    = $subscriptionDetails;
        $this->subscriptionActivation = $subscriptionActivation;
        $this->magazineActivations    = $magazineActivations;
    }

    public function build()
    {
        return $this->subject('Tu compra en Portal PAF — recibo y accesos')
            ->view('emails.purchase_consolidated')
            ->with([
                'order'                  => $this->order,
                'user'                   => $this->user,
                'items'                  => $this->items,
                'totals'                 => $this->totals,
                'subscriptionDetails'    => $this->subscriptionDetails,
                'subscriptionActivation' => $this->subscriptionActivation,
                'magazineActivations'    => $this->magazineActivations,
            ]);
    }
}
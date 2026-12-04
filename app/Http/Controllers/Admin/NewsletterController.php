<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\SubscriberController;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * « Prospection › Envoyer une campagne » dans le dashboard unique.
 * L'envoi (sendCampaign) est celui de SubscriberController : un e-mail CampaignMail par abonné actif.
 */
class NewsletterController extends SubscriberController
{
    public function campaignForm(): View
    {
        return view('admin.prospection.campagne', [
            'total' => Subscriber::where('is_active', true)->count(),
            'parInteret' => DB::table('subscribers')->where('is_active', true)
                ->select('interest_category', DB::raw('count(*) as n'))->groupBy('interest_category')->orderByDesc('n')->get(),
        ]);
    }
}

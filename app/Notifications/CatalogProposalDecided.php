<?php

namespace App\Notifications;

use App\Modules\Catalog\Models\CatalogProposal;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CatalogProposalDecided extends Notification
{
    use Queueable;

    public function __construct(
        public CatalogProposal $proposal,
        public string $decision,
        public ?string $reason = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $nameAr = $this->proposal->name_ar;
        $nameEn = $this->proposal->name_en ?: $nameAr;

        [$titleAr, $bodyAr] = match ($this->decision) {
            'approved' => ['تمت الموافقة على مقترح المنتج', "تم اعتماد المنتج ({$nameAr}) في الكتالوج الموحد."],
            'matched' => ['تم ربط مقترح المنتج بمنتج موحد', "تم ربط ({$nameAr}) بمنتج موجود في الكتالوج الموحد."],
            'needs_modification' => ['مقترح المنتج يحتاج إلى تعديل', "يرجى تعديل مقترح ({$nameAr}): ".($this->reason ?? '')],
            default => ['تم رفض مقترح المنتج', "تم رفض مقترح ({$nameAr}): ".($this->reason ?? '')],
        };

        [$titleEn, $bodyEn] = match ($this->decision) {
            'approved' => ['Catalog Proposal Approved', "Your product proposal ({$nameEn}) has been approved as a canonical product."],
            'matched' => ['Catalog Proposal Matched', "Your product proposal ({$nameEn}) was matched to an existing canonical product."],
            'needs_modification' => ['Catalog Proposal Needs Modification', "Modifications requested for ({$nameEn}): ".($this->reason ?? '')],
            default => ['Catalog Proposal Rejected', "Your product proposal ({$nameEn}) was rejected: ".($this->reason ?? '')],
        };

        return [
            'type' => 'catalog_proposal_decided',
            'proposal_id' => $this->proposal->public_id,
            'decision' => $this->decision,
            'reason' => $this->reason,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
        ];
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toFcm(object $notifiable): array
    {
        $payload = $this->toArray($notifiable);
        $isAr = ($notifiable->locale ?? 'ar') === 'ar';

        return [
            'title' => $isAr ? $payload['title_ar'] : $payload['title_en'],
            'body' => $isAr ? $payload['body_ar'] : $payload['body_en'],
            'data' => [
                'type' => 'catalog_proposal_decided',
                'proposal_id' => (string) $this->proposal->public_id,
                'decision' => $this->decision,
            ],
        ];
    }
}

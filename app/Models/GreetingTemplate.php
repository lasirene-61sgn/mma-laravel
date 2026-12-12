<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GreetingTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'type',
        'title',
        'message',
        'status',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Render a template or custom message by substituting {name} and {date}.
     */
    public static function renderMessage(
        string $rawMessage,
        string $recipientName,
        ?string $dateText = null,
        bool $ensureNameIncluded = false
    ): string {
        $resolvedDate = $dateText ?? Carbon::now()->format('d M Y');
        $hadPlaceholder = (bool) preg_match('/\{\{\s*name\s*\}\}|\{\s*name\s*\}/i', $rawMessage);

        $rendered = preg_replace('/\{\{\s*name\s*\}\}|\{\s*name\s*\}/i', $recipientName, $rawMessage) ?? $rawMessage;
        $rendered = preg_replace('/\{\{\s*date\s*\}\}|\{\s*date\s*\}/i', $resolvedDate, $rendered) ?? $rendered;
        $rendered = trim($rendered);

        if ($ensureNameIncluded && !$hadPlaceholder && $recipientName !== '' && stripos($rendered, $recipientName) === false) {
            $rendered = 'Dear ' . $recipientName . ', ' . $rendered;
        }

        return $rendered;
    }

    public function renderForRecipient(string $recipientName, ?string $dateText = null): string
    {
        return self::renderMessage($this->message, $recipientName, $dateText, true);
    }
}

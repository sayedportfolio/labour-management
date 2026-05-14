<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CompanyInvoice extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'invoice_number',
        'invoice_type',
        'reference_type',
        'reference_id',
        'invoice_date',
        'due_date',
        'billing_period',
        'client_name',
        'client_address',
        'client_email',
        'client_phone',
        'client_gst',
        'description',
        'items',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'currency',
        'status',
        'notes',
        'pdf_path',
        'sent_at',
        'paid_at',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'items' => 'array',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the company that owns the invoice.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the user who created the invoice.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a unique invoice number
     */
    public static function generateInvoiceNumber(int $companyId): string
    {
        $prefix = 'INV';
        $date = now()->format('Ym');
        $random = strtoupper(Str::random(4));

        $invoiceNumber = "{$prefix}{$companyId}{$date}{$random}";

        // Ensure uniqueness
        while (self::where('invoice_number', $invoiceNumber)->exists()) {
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "{$prefix}{$companyId}{$date}{$random}";
        }

        return $invoiceNumber;
    }

    /**
     * Scope to get invoices by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get invoices by type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('invoice_type', $type);
    }

    /**
     * Scope to get invoices by status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get invoices by date range
     */
    public function scopeByDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('invoice_date', [$startDate, $endDate]);
    }

    /**
     * Check if invoice is overdue
     */
    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->status !== 'paid';
    }

    /**
     * Mark invoice as sent
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark invoice as paid
     */
    public function markAsPaid(): void
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    /**
     * Calculate totals from items (for custom invoices)
     */
    public static function calculateTotals(array $items): array
    {
        $subtotal = 0;
        $taxAmount = 0;

        foreach ($items as $item) {
            $lineTotal = ($item['quantity'] ?? 1) * ($item['rate'] ?? 0);
            $subtotal += $lineTotal;

            if (isset($item['tax_rate'])) {
                $taxAmount += $lineTotal * ($item['tax_rate'] / 100);
            }
        }

        return [
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $subtotal + $taxAmount,
        ];
    }

    /**
     * Get formatted total amount
     */
    public function getFormattedTotal(): string
    {
        return $this->currency . ' ' . number_format($this->total_amount, 2);
    }

    /**
     * Get invoice status badge color
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'sent' => 'blue',
            'paid' => 'green',
            'overdue' => 'red',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }
}

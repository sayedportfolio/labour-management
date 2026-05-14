<?php

namespace App\Observers;

use App\Models\CompanyDocument;
use Illuminate\Support\Facades\DB;

class CompanyDocumentObserver
{
    public function created(CompanyDocument $document): void
    {
        try {
            $this->logActivity('created', $document, 'Company document uploaded: ' . $document->document_type);
        } catch (\Exception $e) {
            // Log the error but don't fail the creation
            \Illuminate\Support\Facades\Log::error('Failed to log company document creation', [
                'document_id' => $document->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function updated(CompanyDocument $document): void
    {
        if ($document->wasChanged('status')) {
            $status = $document->status;
            $this->logActivity('updated', $document, "Document status changed to: {$status}");
        } elseif ($document->wasChanged('verified_at')) {
            $this->logActivity('updated', $document, 'Document verified');
        } elseif ($document->wasChanged('file_path')) {
            $this->logActivity('updated', $document, 'Document file replaced');
        } else {
            $this->logActivity('updated', $document, 'Document updated');
        }
    }

    public function deleted(CompanyDocument $document): void
    {
        $this->logActivity('deleted', $document, 'Company document deleted: ' . $document->document_type);
    }

    private function logActivity(string $event, CompanyDocument $document, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => CompanyDocument::class,
            'model_id' => $document->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'company_documents',
            'description' => $description,
            'old_values' => json_encode($document->getOriginal()),
            'new_values' => json_encode($document->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}

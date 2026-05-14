<?php

namespace App\Observers;

use App\Models\LabourDocument;
use Illuminate\Support\Facades\DB;

class LabourDocumentObserver
{
    public function created(LabourDocument $document): void
    {
        try {
            $this->logActivity('created', $document, 'Labour document uploaded: ' . $document->document_type);
        } catch (\Exception $e) {
            // Log the error but don't fail the creation
            \Illuminate\Support\Facades\Log::error('Failed to log labour document creation', [
                'document_id' => $document->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function updated(LabourDocument $document): void
    {
        if ($document->wasChanged('status')) {
            $status = $document->status;
            $this->logActivity('updated', $document, "Document status changed to: {$status}");
        } elseif ($document->wasChanged('is_verified')) {
            $action = $document->is_verified ? 'verified' : 'unverified';
            $this->logActivity('updated', $document, "Document {$action}");
        } elseif ($document->wasChanged('file_path')) {
            $this->logActivity('updated', $document, 'Document file replaced');
        } else {
            $this->logActivity('updated', $document, 'Document updated');
        }
    }

    public function deleted(LabourDocument $document): void
    {
        $this->logActivity('deleted', $document, 'Labour document deleted: ' . $document->document_type);
    }

    private function logActivity(string $event, LabourDocument $document, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => LabourDocument::class,
            'model_id' => $document->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'labour_documents',
            'description' => $description,
            'old_values' => json_encode($document->getOriginal()),
            'new_values' => json_encode($document->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}

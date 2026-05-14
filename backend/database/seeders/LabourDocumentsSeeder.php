<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LabourDocumentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample labour documents...');

        // Get the company
        $company = DB::table('companies')->where('email', 'info@techsolutions.com')->first();

        if (!$company) {
            $this->command->error('Company not found.');
            return;
        }

        // Labour documents data
        $labourDocuments = [
            // Amit Sharma's documents
            [
                'user_email' => 'amit.sharma@demo.com',
                'documents' => [
                    [
                        'document_type' => 'aadhaar_card',
                        'document_number' => '123456789012',
                        'file_path' => 'documents/labour/amit_sharma_aadhaar.pdf',
                        'file_name' => 'Aadhaar_Card_Amit_Sharma.pdf',
                        'file_size' => 153600, // 150KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2010-05-15',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'Aadhaar Card for identity verification',
                    ],
                    [
                        'document_type' => 'pan_card',
                        'document_number' => 'AAAAA1234A',
                        'file_path' => 'documents/labour/amit_sharma_pan.pdf',
                        'file_name' => 'PAN_Card_Amit_Sharma.pdf',
                        'file_size' => 122880, // 120KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2015-08-20',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'PAN Card for tax purposes',
                    ],
                    [
                        'document_type' => 'bank_passbook',
                        'document_number' => '1234567890',
                        'file_path' => 'documents/labour/amit_sharma_bank.pdf',
                        'file_name' => 'Bank_Passbook_Amit_Sharma.pdf',
                        'file_size' => 204800, // 200KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2020-01-10',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'Bank passbook for salary deposits',
                    ],
                ],
            ],
            // Priya Patel's documents
            [
                'user_email' => 'priya.patel@demo.com',
                'documents' => [
                    [
                        'document_type' => 'aadhaar_card',
                        'document_number' => '234567890123',
                        'file_path' => 'documents/labour/priya_patel_aadhaar.pdf',
                        'file_name' => 'Aadhaar_Card_Priya_Patel.pdf',
                        'file_size' => 148480, // 145KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2012-09-22',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'Aadhaar Card for identity verification',
                    ],
                    [
                        'document_type' => 'pan_card',
                        'document_number' => 'BBBBB2345B',
                        'file_path' => 'documents/labour/priya_patel_pan.pdf',
                        'file_name' => 'PAN_Card_Priya_Patel.pdf',
                        'file_size' => 135168, // 132KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2018-11-15',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'PAN Card for tax purposes',
                    ],
                ],
            ],
            // Vikram Singh's documents
            [
                'user_email' => 'vikram.singh@demo.com',
                'documents' => [
                    [
                        'document_type' => 'aadhaar_card',
                        'document_number' => '345678901234',
                        'file_path' => 'documents/labour/vikram_singh_aadhaar.pdf',
                        'file_name' => 'Aadhaar_Card_Vikram_Singh.pdf',
                        'file_size' => 162816, // 159KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2008-12-08',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'Aadhaar Card for identity verification',
                    ],
                    [
                        'document_type' => 'pan_card',
                        'document_number' => 'CCCCC3456C',
                        'file_path' => 'documents/labour/vikram_singh_pan.pdf',
                        'file_name' => 'PAN_Card_Vikram_Singh.pdf',
                        'file_size' => 129024, // 126KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2016-03-30',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'PAN Card for tax purposes',
                    ],
                    [
                        'document_type' => 'experience_certificate',
                        'document_number' => null,
                        'file_path' => 'documents/labour/vikram_singh_experience.pdf',
                        'file_name' => 'Experience_Certificate_Vikram_Singh.pdf',
                        'file_size' => 256000, // 250KB
                        'mime_type' => 'application/pdf',
                        'issue_date' => '2023-12-31',
                        'expiry_date' => null,
                        'status' => 'approved',
                        'notes' => 'Experience certificate from previous employer',
                    ],
                ],
            ],
        ];

        $totalDocuments = 0;

        foreach ($labourDocuments as $labourDoc) {
            $user = DB::table('users')->where('email', $labourDoc['user_email'])->first();
            $labour = DB::table('labours')->where('user_id', $user->id ?? 0)->first();

            if ($labour && $user) {
                foreach ($labourDoc['documents'] as $doc) {
                    DB::table('labour_documents')->updateOrInsert(
                        [
                            'labour_id' => $labour->id,
                            'document_type' => $doc['document_type'],
                        ],
                        [
                            'company_id' => $company->id,
                            'document_number' => $doc['document_number'],
                            'file_path' => $doc['file_path'],
                            'file_name' => $doc['file_name'],
                            'file_size' => $doc['file_size'],
                            'mime_type' => $doc['mime_type'],
                            'issue_date' => $doc['issue_date'],
                            'expiry_date' => $doc['expiry_date'],
                            'status' => $doc['status'],
                            'is_verified' => $doc['status'] === 'approved',
                            'verification_notes' => $doc['status'] === 'approved' ? 'Document verified by HR' : null,
                            'uploaded_by' => $user->id,
                            'verified_by' => $doc['status'] === 'approved' ? $user->id : null,
                            'verified_at' => $doc['status'] === 'approved' ? now() : null,
                            'notes' => $doc['notes'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                    $totalDocuments++;
                }
            }
        }

        $this->command->info('✅ Created ' . $totalDocuments . ' labour documents');
        $this->command->info('   - Aadhaar Cards, PAN Cards, Bank Passbooks');
        $this->command->info('   - Experience Certificates for senior employees');
        $this->command->info('   - All documents approved and verified');
    }
}

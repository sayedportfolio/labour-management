<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanyDocumentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample company documents...');

        // Get the company and users
        $company = DB::table('companies')->where('email', 'info@techsolutions.com')->first();
        $companyUser = DB::table('users')->where('email', 'company@demo.com')->first();

        if (!$company || !$companyUser) {
            $this->command->error('Company or company user not found.');
            return;
        }

        // Sample company documents
        $documents = [
            [
                'document_type' => 'gst_certificate',
                'document_number' => '22AAAAA0000A1Z5',
                'file_path' => 'documents/company/gst_certificate.pdf',
                'file_name' => 'GST_Certificate_TechSolutions.pdf',
                'file_size' => 245760, // 240KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2023-04-15',
                'expiry_date' => '2030-04-14',
                'status' => 'active',
                'notes' => 'GST Registration Certificate for Tech Solutions Pvt Ltd',
            ],
            [
                'document_type' => 'pan_card',
                'document_number' => 'AAAAA0000A',
                'file_path' => 'documents/company/pan_card.pdf',
                'file_name' => 'PAN_Card_TechSolutions.pdf',
                'file_size' => 184320, // 180KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2020-01-10',
                'expiry_date' => null, // PAN cards don't expire
                'status' => 'active',
                'notes' => 'PAN Card for Tech Solutions Pvt Ltd',
            ],
            [
                'document_type' => 'incorporation_certificate',
                'document_number' => 'U72900MH2020PTC123456',
                'file_path' => 'documents/company/incorporation.pdf',
                'file_name' => 'Incorporation_Certificate_TechSolutions.pdf',
                'file_size' => 315392, // 308KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2020-03-15',
                'expiry_date' => null,
                'status' => 'active',
                'notes' => 'Certificate of Incorporation from Ministry of Corporate Affairs',
            ],
            [
                'document_type' => 'pf_establishment',
                'document_number' => 'MH/12345',
                'file_path' => 'documents/company/pf_establishment.pdf',
                'file_name' => 'PF_Establishment_Code_TechSolutions.pdf',
                'file_size' => 198656, // 194KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2020-05-20',
                'expiry_date' => null,
                'status' => 'active',
                'notes' => 'EPFO Establishment Code Certificate',
            ],
            [
                'document_type' => 'esi_registration',
                'document_number' => '31-12345-67890',
                'file_path' => 'documents/company/esi_registration.pdf',
                'file_name' => 'ESI_Registration_TechSolutions.pdf',
                'file_size' => 167936, // 164KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2020-06-10',
                'expiry_date' => null,
                'status' => 'active',
                'notes' => 'Employee State Insurance Registration Certificate',
            ],
            [
                'document_type' => 'professional_tax',
                'document_number' => 'PT/MH/2020/001234',
                'file_path' => 'documents/company/professional_tax.pdf',
                'file_name' => 'Professional_Tax_Certificate_TechSolutions.pdf',
                'file_size' => 143360, // 140KB
                'mime_type' => 'application/pdf',
                'issue_date' => '2020-07-01',
                'expiry_date' => '2026-03-31',
                'status' => 'active',
                'notes' => 'Professional Tax Registration Certificate - Maharashtra',
            ],
        ];

        foreach ($documents as $doc) {
            DB::table('company_documents')->updateOrInsert(
                [
                    'company_id' => $company->id,
                    'document_type' => $doc['document_type'],
                ],
                [
                    'document_number' => $doc['document_number'],
                    'file_path' => $doc['file_path'],
                    'file_name' => $doc['file_name'],
                    'file_size' => $doc['file_size'],
                    'mime_type' => $doc['mime_type'],
                    'issue_date' => $doc['issue_date'],
                    'expiry_date' => $doc['expiry_date'],
                    'status' => $doc['status'],
                    'notes' => $doc['notes'],
                    'uploaded_by' => $companyUser->id,
                    'verified_by' => $companyUser->id,
                    'verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('✅ Created ' . count($documents) . ' company documents');
        $this->command->info('   - GST Certificate, PAN Card, Incorporation Certificate');
        $this->command->info('   - PF Establishment, ESI Registration, Professional Tax');
        $this->command->info('   - All documents marked as active and verified');
    }
}

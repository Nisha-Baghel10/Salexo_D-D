<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Copies the content that was hard-coded in the Salexo HTML website into the
 * new tables, so the website looks the same right after migrating and the
 * Super Admin can edit everything from the panel:
 *   - Terms & Conditions and Privacy Policy (version 1.0, published)
 *   - 8 testimonials, the blog articles
 *   - Request-a-demo form fields (name, email, mobile, clinic name, message)
 * Each table is only filled when it is still empty, so running it again is safe.
 */
return new class extends Migration
{
    public function up()
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/website_content.json')), true);
        $now = now();

        if (!DB::table('legal_documents')->exists()) {
            foreach (['terms' => 'Terms & Conditions', 'privacy' => 'Privacy Policy'] as $type => $title) {
                DB::table('legal_documents')->insert([
                    'type' => $type,
                    'title' => $title,
                    'version' => '1.0',
                    'summary' => $data[$type]['summary'] ?? null,
                    'content' => $data[$type]['content'],
                    'is_published' => 1,
                    'published_at' => $now,
                    'effective_date' => $now->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!DB::table('testimonials')->exists()) {
            foreach ($data['testimonials'] as $row) {
                DB::table('testimonials')->insert($row + ['iStatus' => 1, 'isDelete' => 0, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        if (!DB::table('blogs')->exists()) {
            foreach ($data['blogs'] as $row) {
                DB::table('blogs')->insert($row + [
                    'meta_title' => $row['title'],
                    'meta_description' => $row['description'],
                    'is_published' => 1,
                    'isDelete' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!DB::table('demo_form_fields')->exists()) {
            $fields = [
                ['name', 'Full name', 'text', 'Dr. Ananya Iyer', 1, 80],
                ['email', 'Email address', 'email', 'you@clinic.com', 1, 150],
                ['mobile', 'Mobile number', 'tel', '10-digit mobile number', 1, 10],
                ['clinic_name', 'Clinic name', 'text', 'Smile Studio Dental', 0, 150],
                ['message', 'Message', 'textarea', "Tell us about your clinic: number of chairs, what you'd like to see…", 0, 500],
            ];
            foreach ($fields as $i => [$key, $label, $type, $placeholder, $required, $max]) {
                DB::table('demo_form_fields')->insert([
                    'field_key' => $key,
                    'label' => $label,
                    'type' => $type,
                    'placeholder' => $placeholder,
                    'is_required' => $required,
                    'is_active' => 1,
                    'is_system' => 1,
                    'max_length' => $max,
                    'sort_order' => ($i + 1) * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        // Content may have been edited by the Super Admin; nothing is removed on rollback.
    }
};

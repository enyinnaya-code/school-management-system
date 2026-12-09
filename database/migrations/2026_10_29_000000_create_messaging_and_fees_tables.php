<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin-editable settings (SMTP, SMS provider, Paystack, bank accounts). Secrets are stored encrypted.
        Schema::create('app_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->boolean('is_secret')->default(false);
            $t->timestamps();
        });

        // ---- messaging
        Schema::create('broadcasts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('audience', 30);                 // all_parents | class_parents | all_staff | everyone
            $t->json('class_ids')->nullable();
            $t->json('channels');                       // ["email","sms","portal"]
            $t->string('status', 20)->default('pending'); // pending | sending | done
            $t->unsignedInteger('total')->default(0);
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('broadcast_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('broadcast_id')->constrained('broadcasts')->cascadeOnDelete();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('kind', 10)->default('parent');  // parent | staff
            $t->boolean('processed')->default(false);
            $t->string('email_status', 10)->nullable(); // sent | failed | skipped
            $t->string('email_error')->nullable();
            $t->string('sms_status', 10)->nullable();
            $t->string('sms_error')->nullable();
            $t->timestamps();
            $t->index(['broadcast_id', 'processed']);
        });

        // ---- school fees
        Schema::create('fee_structures', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('term_id');
            $t->unsignedBigInteger('school_class_id')->nullable(); // null = every class
            $t->string('title');
            $t->decimal('amount', 12, 2);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['term_id', 'school_class_id']);
        });

        Schema::create('fee_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no')->unique();
            $t->unsignedBigInteger('student_id');
            $t->unsignedBigInteger('session_id');
            $t->unsignedBigInteger('term_id');
            $t->unsignedBigInteger('school_class_id')->nullable();
            $t->decimal('total', 12, 2)->default(0);
            $t->decimal('paid', 12, 2)->default(0);
            $t->string('status', 10)->default('unpaid'); // unpaid | partial | paid
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'term_id']);       // generating twice never double-bills
            $t->index('status');
        });

        Schema::create('fee_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $t->string('title');
            $t->decimal('amount', 12, 2);
            $t->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $t->unsignedBigInteger('student_id');
            $t->unsignedBigInteger('payer_id')->nullable();
            $t->decimal('amount', 12, 2);
            $t->string('method', 20);                    // paystack | bank_transfer | cash
            $t->string('reference')->unique();
            $t->string('status', 12)->default('pending'); // pending | successful | failed | rejected
            $t->timestamp('paid_at')->nullable();
            $t->string('receipt_no')->nullable()->unique();
            $t->string('depositor_name')->nullable();
            $t->string('bank_name')->nullable();
            $t->date('transfer_date')->nullable();
            $t->string('proof_path')->nullable();
            $t->text('note')->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->json('gateway_response')->nullable();
            $t->timestamps();
            $t->index(['status', 'method']);
        });
    }

    public function down(): void
    {
        foreach (['fee_payments', 'fee_invoice_items', 'fee_invoices', 'fee_structures', 'broadcast_recipients', 'broadcasts', 'app_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

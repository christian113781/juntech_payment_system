<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('job_requests', function (Blueprint $table) {
           $table->id();
 
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('address');
            $table->string('issue_type');
            $table->text('description');
 
            $table->enum('priority', ['Low', 'Normal', 'High', 'Urgent'])
                  ->default('Normal');
 
            $table->enum('status', ['New', 'In Progress', 'Resolved'])
                  ->default('New');
 
            // Matches the JS `receivedAt` epoch-ms timestamp used for sorting;
            // kept distinct from created_at in case records are imported later
            // than they were actually received.
            $table->timestamp('received_at');

            $table->timestamps(); // created_at / updated_at
 
            $table->index(['priority']);
            $table->index(['status']);
            $table->index(['received_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_requests');
    }
};

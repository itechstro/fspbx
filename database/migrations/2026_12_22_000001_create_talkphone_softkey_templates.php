<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('talkphone_softkey_templates')) {
            Schema::create('talkphone_softkey_templates', function (Blueprint $table) {
                $table->uuid('talkphone_softkey_template_uuid')
                    ->primary()
                    ->default(DB::raw('uuid_generate_v4()'));
                $table->uuid('domain_uuid')->index();
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->string('enabled', 5)->default('true');
                $table->timestamps();

                $table->index(['domain_uuid', 'name'], 'talkphone_softkey_templates_domain_name_idx');
            });
        }

        if (! Schema::hasTable('talkphone_softkey_template_keys')) {
            Schema::create('talkphone_softkey_template_keys', function (Blueprint $table) {
                $table->uuid('talkphone_softkey_template_key_uuid')
                    ->primary()
                    ->default(DB::raw('uuid_generate_v4()'));
                $table->uuid('talkphone_softkey_template_uuid')->index();
                $table->unsignedSmallInteger('key_index');
                $table->string('key_type', 50)->nullable();
                $table->string('key_value', 80)->nullable();
                $table->string('key_label', 40)->nullable();
                $table->timestamps();

                $table->unique(
                    ['talkphone_softkey_template_uuid', 'key_index'],
                    'talkphone_softkey_template_keys_index_unique'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('talkphone_softkey_template_keys');
        Schema::dropIfExists('talkphone_softkey_templates');
    }
};

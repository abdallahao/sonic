<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_cms_terms', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->text('content');
            // Plain-text projection can be generated later from the rich content.
            $table->text('content_text')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_contact_us', function (Blueprint $table): void {
            $table->id();
            // Contact messages may arrive with either an email or a mobile number.
            $table->string('email')->nullable();
            $table->string('mobile_no', 20)->nullable();
            $table->text('content');
            // Replies stay null until an admin answers the message.
            $table->text('reply_msg')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('cms_social_media_links', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('content');
            $table->timestamps();
        });

        Schema::create('core_ads', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('vendor_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('starting_date');
            $table->date('ended_date');
            $table->boolean('status');
            $table->unsignedBigInteger('admin_status');
            $table->timestamps();

            // Restrict hard deletes while ads still reference these records.
            $table->foreign('vendor_id', 'core_ads_vendor_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('admin_status', 'core_ads_admin_status_fk')
                ->references('id')
                ->on('um_admin_status_for_vendor_activities')
                ->restrictOnDelete();
        });

        Schema::create('core_types_of_features', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('core_features', function (Blueprint $table): void {
            $table->id();
            // Polymorphic owner: any model can receive features.
            $table->morphs('typeable');
            // Match core_types_of_features.id for the explicit FK.
            $table->unsignedBigInteger('feature_type');
            $table->boolean('status');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();

            // Restrict hard deletes while features still reference a type.
            $table->foreign('feature_type', 'core_features_feature_type_fk')
                ->references('id')
                ->on('core_types_of_features')
                ->restrictOnDelete();
        });

        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            // Polymorphic owner: media can attach to any model.
            $table->morphs('model');
            $table->string('path');
            // MIME type may be unknown for externally stored or legacy files.
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            // Laravel's standard UUID keyed notifications schema.
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('media');
        Schema::dropIfExists('core_features');
        Schema::dropIfExists('core_types_of_features');
        Schema::dropIfExists('core_ads');
        Schema::dropIfExists('cms_social_media_links');
        Schema::dropIfExists('cms_contact_us');
        Schema::dropIfExists('cms_cms_terms');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email');
            $table->string('plan')->default('free')->after('role');
            $table->string('status')->default('active')->after('plan');
            $table->timestamp('last_active_at')->nullable()->after('status');
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('artwork');
            $table->unsignedBigInteger('monthly_listeners')->default(0)->after('is_verified');
        });

        Schema::table('albums', function (Blueprint $table) {
            $table->string('status')->default('published')->after('description');
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('album_id')->constrained()->nullOnDelete();
            $table->string('cover_url')->nullable()->after('audio_url');
            $table->date('release_date')->nullable()->after('track_number');
            $table->string('status')->default('published')->after('release_date');
        });

        Schema::create('stream_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedBigInteger('streams')->default(0);
            $table->timestamps();
        });

        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('stream_days');

        Schema::table('songs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['cover_url', 'release_date', 'status']);
        });

        Schema::table('albums', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'monthly_listeners']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'plan', 'status', 'last_active_at']);
        });
    }
};

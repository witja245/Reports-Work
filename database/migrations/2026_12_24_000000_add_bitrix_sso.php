<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Поддержка SSO-входа через локальное приложение Битрикс24:
     * - users.bitrix_id — привязка пользователя ЛК к ID сотрудника Б24;
     * - bitrix_app_tokens — эталон APPLICATION_TOKEN для проверки источника запроса.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('bitrix_id')->nullable()->unique()->after('id');
        });

        Schema::create('bitrix_app_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('member_id')->unique();
            $table->string('application_token');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitrix_app_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bitrix_id');
        });
    }
};

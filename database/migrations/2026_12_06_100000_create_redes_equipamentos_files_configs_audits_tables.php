<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cadastro de redes e equipamentos (MAC/IP) trazido do copaco.
     *
     * As colunas seguem as do copaco para que os dados exportados por
     * scripts/pega-tabelas-copaco.sh sejam importados direto (scripts/importa-no-rede.sh).
     * Ficaram de fora: redes.active_freeradius (freeradius não veio para o rede).
     */
    public function up(): void
    {
        Schema::create('redes', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('nome');
            $table->ipAddress('iprede');
            $table->ipAddress('gateway');
            $table->string('dns')->nullable();
            $table->string('ntp')->nullable();
            $table->string('netbios')->nullable();
            $table->integer('cidr');
            $table->integer('vlan')->nullable();
            $table->string('ad_domain')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('active_dhcp')->nullable()->default(true);
            $table->text('dhcpd_subnet_options')->nullable();
            $table->string('shared_network')->nullable();
            // só administradores podem cadastrar equipamentos nesta rede
            $table->boolean('onlyadmin')->nullable()->default(true);
        });

        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id();
            $table->string('patrimonio')->nullable();
            $table->text('descricao')->nullable();
            $table->macAddress('macaddress')->unique();
            $table->string('local')->nullable();
            $table->date('vencimento');
            $table->ipAddress('ip')->nullable();
            $table->foreignId('rede_id')->nullable()->constrained('redes')->nullOnDelete();
            $table->timestamps();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        // Anexos dos equipamentos (arquivo em storage/app, caminho em path)
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('original_name');
            $table->string('path');
            $table->string('mimetype');
            $table->foreignId('equipamento_id')->nullable()->constrained('equipamentos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        // Configurações chave/valor do DHCP (dhcp_global, shared_network)
        Schema::create('configs', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->text('key');
            $table->longText('value')->nullable();
        });

        // Histórico de alterações (owen-it/laravel-auditing), mesmo formato do copaco
        Schema::create('audits', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_type')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->morphs('auditable');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->text('url')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent', 1023)->nullable();
            $table->string('tags')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'user_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
        Schema::dropIfExists('configs');
        Schema::dropIfExists('files');
        Schema::dropIfExists('equipamentos');
        Schema::dropIfExists('redes');
    }
};

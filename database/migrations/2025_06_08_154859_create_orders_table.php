<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->double('sub_total', 10, 2);
            $table->double('grand_total', 10, 2);
            $table->double('shipping', 10, 2);
            $table->double('discount', 10, 2)->nullable();
            $table->enum('payment_status', ['paid', 'not paid'])->default("not paid");
            $table->enum('status', ['pending', 'shipped', 'delivered', 'cancelled'])->default("pending");
            $table->string('name');
            $table->string('email');
            $table->string('mobile');
            $table->string('address');
            $table->string('city');
            $table->string('state');
            $table->string('zip');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('orders');
    }
}

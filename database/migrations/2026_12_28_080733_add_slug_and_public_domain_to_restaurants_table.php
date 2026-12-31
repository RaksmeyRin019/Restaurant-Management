<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->after('name');
            $table->string('public_domain', 255)->nullable()->after('slug');
        });

        // Generate unique slugs for existing restaurants.
        $restaurants = DB::table('restaurants')
            ->select('id', 'name')
            ->orderBy('id')
            ->get();

        foreach ($restaurants as $restaurant) {
            $baseSlug = Str::slug($restaurant->name);

            if ($baseSlug === '') {
                $baseSlug = 'restaurant';
            }

            $slug = $baseSlug;
            $counter = 1;

            while (
                DB::table('restaurants')
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            DB::table('restaurants')
                ->where('id', $restaurant->id)
                ->update([
                    'slug' => $slug,
                ]);
        }

        Schema::table('restaurants', function (Blueprint $table) {
            $table->unique('slug', 'restaurants_slug_unique');
            $table->unique('public_domain', 'restaurants_domain_unique');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropUnique('restaurants_slug_unique');
            $table->dropUnique('restaurants_domain_unique');

            $table->dropColumn([
                'slug',
                'public_domain',
            ]);
        });
    }
};

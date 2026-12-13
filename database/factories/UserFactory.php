<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
/**
 * Factory untuk membuat data pengguna contoh pada pengujian.
 * Alasan: Nilai default dipusatkan agar setiap test dapat membuat pengguna dengan pola yang konsisten.
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Mengembalikan atribut default pengguna untuk data pengujian.
     * Alasan: Kata sandi dibuat sekali lalu dipakai ulang agar factory lebih cepat.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Mengubah state pengguna agar alamat email belum diverifikasi.
     * Alasan: Method ini membantu test yang membutuhkan pengguna tanpa verifikasi.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Dos empresas cliente para demostrar el aislamiento. Contraseña de prueba: "password".
    public function run(): void
    {
        $empresas = [
            'Tienda Andina' => ['Ana Torres', 'ana@andina.test', [['Laptop', 850.00, 10], ['Mouse', 15.50, 100], ['Teclado', 35.90, 50]]],
            'Comercial Pacífico' => ['Luis Pérez', 'luis@pacifico.test', [['Silla ergonómica', 189.99, 20], ['Escritorio', 240.00, 5]]],
        ];

        foreach ($empresas as $nombre => [$usuario, $email, $productos]) {
            $tenant = Tenant::create(['nombre' => $nombre]);

            User::factory()->create(['tenant_id' => $tenant->id, 'name' => $usuario, 'email' => $email]);

            foreach ($productos as [$producto, $precio, $stock]) {
                Producto::create(['tenant_id' => $tenant->id, 'nombre' => $producto, 'precio' => $precio, 'stock' => $stock]);
            }
        }
    }
}

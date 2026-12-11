<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Database\Seeders\UsuarioSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
   $this->call(GeneroSeeder::class);
$this->call(EstadoLibroSeeder::class);
$this->call([
        PaisSeeder::class,
        EstadoSeeder::class,
        MunicipioSeeder::class,
        CiudadSeeder::class,
        TipoUsuarioSeeder::class,    
        EstadoUsuarioSeeder::class,   
        UsuarioSeeder::class,
    ]);
    }
}

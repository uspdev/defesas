<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class File extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function agendamento()
    {
        return $this->belongsTo(Agendamento::class);
    }

    public function nomeUsuario($id){
        return User::where('id',$id)->first()->name;
    }


    protected function originalName(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Str::squish((string) $value),
        );
    }

}

<?php

namespace App\Http\Controllers;

use App\Models\File;
use Illuminate\Http\Request;
use Auth;
use App\Models\Agendamento;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class FileController extends Controller
{
    public function store(Request $request){
        $this->authorize('admin');
        $request->validate([
            'file' => 'required|mimetypes:application/pdf|max:122880',
            'tipo' => 'required',
            'agendamento_id' => 'required|integer|exists:agendamentos,id',
        ]);

        $agendamento = Agendamento::findOrFail($request->agendamento_id);

        if ($agendamento->status != 0) {
            session()->flash('alert-danger', 'Não é possível adicionar outro arquivo, pois a defesa já foi publicada!');
            return back();
        }

        $upload = $request->file('file');
        $path = $upload->store('.');

        try {
            $file = new File;
            $file->agendamento_id = $agendamento->id;
            $file->original_name = $this->nomeSeguro($upload->getClientOriginalName());
            $file->path = $path;
            $file->tipo = $request->tipo;
            $file->user_id_admin = Auth::user()->id;
            $file->save();
        } catch (\Throwable $e) {
            // Se o banco falhar, apaga o arquivo enviado para não deixar órfãos no armazenamento
            Storage::delete($path);
            throw $e;
        }

        return back();
    }

    public function show(File $file){
        $this->authorize('biblioteca');
        if (! Storage::exists($file->path)) {
            abort(404, 'Arquivo não encontrado. Envie-o novamente ou entre em contato com o suporte.');
        }
        return Storage::download($file->path, $file->original_name);
    }

    public function destroy(File $file){
        $this->authorize('admin');
        $agendamento = Agendamento::find($file->agendamento_id);
        if($agendamento->status == 0){
            Storage::delete($file->path);
            $file->delete();
        }
        else{
            session()->flash('alert-danger', 'Não é possível excluir um arquivo já publicado!');
        }
        return back();
    }

    /**
    * Limpa espaços e quebras de linha e limita o tamanho do nome, mantendo a extensão.
    */
    private function nomeSeguro(string $nome, int $limite = 200): string
    {
        $nome = Str::squish($nome);
        $extensao = pathinfo($nome, PATHINFO_EXTENSION);
        $base = pathinfo($nome, PATHINFO_FILENAME);

        return Str::limit($base, $limite, '') . ($extensao !== '' ? '.' . $extensao : '');
    }

}

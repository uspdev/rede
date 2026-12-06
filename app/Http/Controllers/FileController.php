<?php

namespace App\Http\Controllers;

use App\Models\Equipamento;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Anexos dos equipamentos */
class FileController extends Controller
{
    public function store(Request $request, Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $request->validate(['file' => 'required|file|max:20480']);

        $upload = $request->file('file');
        $equipamento->files()->create([
            'original_name' => $upload->getClientOriginalName(),
            'mimetype' => $upload->getClientMimeType(),
            'path' => $upload->store('equipamentos'),
            'user_id' => auth()->id(),
        ]);

        session()->flash('alert-success', 'Arquivo enviado.');
        return back();
    }

    public function show(File $file)
    {
        $this->autorizar('view', $file);
        abort_unless(Storage::exists($file->path), 404, 'Arquivo não encontrado no servidor.');

        // imagens abrem no navegador (miniaturas); o resto baixa
        return $file->imagem
            ? Storage::response($file->path, $file->original_name)
            : Storage::download($file->path, $file->original_name);
    }

    public function destroy(File $file)
    {
        $this->autorizar('delete', $file);
        Storage::delete($file->path);
        $file->delete();
        session()->flash('alert-success', "Arquivo {$file->original_name} excluído.");
        return back();
    }

    /** Anexo sem equipamento (equipamento apagado no copaco) só o admin acessa */
    private function autorizar(string $acao, File $file): void
    {
        $file->equipamento ? Gate::authorize($acao, $file->equipamento) : Gate::authorize('admin');
    }
}

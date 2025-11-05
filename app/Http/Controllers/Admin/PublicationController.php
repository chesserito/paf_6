<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class PublicationController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Publications/Index', [
            'publications' => Publication::paginate(10),
        ]);
    }
 
    public function create()
    {
        return Inertia::render('Admin/Publications/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required',
            'subdomain'  => 'nullable|alpha_dash|unique:publications,subdomain',
            'active'     => 'boolean',
            'logo' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg|max:2048',

        ]);

        $data['subdomain'] = $request->filled('subdomain') ? $request->subdomain : null;

        if ($data['subdomain'] === null && Publication::whereNull('subdomain')->exists()) {
            return back()->withErrors(['subdomain' => 'Ya existe una publicación principal.'])->withInput();
        }

        // Procesar logo si existe
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('publication_logos', 'public');
        }

        Publication::create($data);

        return redirect()->route('admin.publications.index')->with('success', 'Publicación creada');
    }

public function update(Request $request, Publication $publication)
{
    Log::info('Iniciando actualización de publicación.', [
        'publication_id' => $publication->id,
        'input' => $request->all(),
        'files' => $request->allFiles(),
    ]);

    try {
        $data = $request->validate([
            'name'           => 'required',
            'subdomain'      => 'nullable|alpha_dash|unique:publications,subdomain,' . $publication->id,
            'active'         => 'boolean',
            'logo' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg|max:2048',

        ]);

        Log::info('Validación exitosa.', $data);

        $data['subdomain'] = $request->filled('subdomain') ? $request->subdomain : null;

        if ($data['subdomain'] === null && Publication::whereNull('subdomain')->where('id', '!=', $publication->id)->exists()) {
            Log::warning('Intento de asignar otra publicación como principal (subdominio null).');
            return back()->withErrors(['subdomain' => 'Ya existe una publicación principal.'])->withInput();
        }

        if ($request->hasFile('logo')) {
            Log::info('Archivo logo recibido.', [
                'original_name' => $request->file('logo')->getClientOriginalName(),
                'mime_type' => $request->file('logo')->getClientMimeType(),
            ]);

            // Borrar logo anterior si existe
            if ($publication->logo_path && Storage::disk('public')->exists($publication->logo_path)) {
                Log::info('Eliminando logo anterior.', ['path' => $publication->logo_path]);
                Storage::disk('public')->delete($publication->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('publication_logos', 'public');
            Log::info('Nuevo logo almacenado.', ['path' => $data['logo_path']]);
        }

        $publication->update($data);
        Log::info('Publicación actualizada exitosamente.', ['updated_data' => $data]);

        return redirect()->route('admin.publications.index')->with('success', 'Publicación actualizada');
    } catch (\Exception $e) {
        Log::error('Error al actualizar publicación.', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
        return back()->withErrors(['error' => 'Error al actualizar publicación'])->withInput();
    }
}



    public function edit(Publication $publication)
    {
        return Inertia::render('Admin/Publications/Edit', [
            'publication' => $publication
        ]);
    }


    public function destroy(Publication $publication)
    {
        $publication->delete();
        return redirect()->route('admin.publications.index')->with('success', 'Eliminada');
    }
}

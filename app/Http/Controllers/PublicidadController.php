<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\AdvertisingPDF;
use App\Models\Click;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PublicidadController extends Controller
{
    // Lista las campañas y muestra las estadísticas.
    public function index()
    {
        $campaigns = Campaign::with(['pdfs', 'clicks'])->withCount('clicks')->get();
        return Inertia::render('Admin/Publicidad/Index', [
            'campaigns' => $campaigns,
        ]);
    }
    
    // Muestra el formulario para crear una nueva campaña.
    public function create()
    {
        return Inertia::render('Admin/Publicidad/Create');
    }

    // Guarda la nueva campaña y sube el PDF.
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'target_url' => 'required|url',
            'pdf' => 'required|file|mimes:pdf',
        ]);

        $campaign = Campaign::create($request->only('name', 'description', 'target_url'));

    
        // Subir el PDF
        $pdfFile = $request->file('pdf');
        $originalFilename = $pdfFile->getClientOriginalName();
        $filename = $campaign->id . '-' . time() . '-' . $originalFilename;
        $pdfFile->storeAs('public/publicidad', $filename);
    
        AdvertisingPDF::create([
            'campaign_id' => $campaign->id,
            'filename' => $filename,
            'original_filename' => $originalFilename,
        ]);
    
        return redirect()->route('admin.publicidad.show', $campaign->id)
            ->with('success', 'Campaña creada exitosamente. Recuerda utilizar el enlace de seguimiento en tu PDF.')
            ->with('tracking_link', route('track.click', $campaign->id));

    }

    // Maneja la descarga del PDF y contabiliza la descarga.
    public function download($filename)
    {
        $pdf = AdvertisingPDF::where('filename', $filename)->firstOrFail();

        // Incrementar el contador de descargas
        $pdf->increment('download_count');

        return Storage::download('public/publicidad/' . $filename, $pdf->original_filename);
    }

    // Registra el clic y redirige al destino real.
    public function trackClick(Campaign $campaign)
    {
        // Registrar el clic
        Click::create(['campaign_id' => $campaign->id]);
    
        // Redirigir al destino real
        return redirect($campaign->target_url);
    }
    

    // Muestra detalles y estadísticas de una campaña.
    public function show(Campaign $campaign)
    {
        $campaign->load(['pdfs', 'clicks']);
        $campaign->loadCount('clicks');

        return Inertia::render('Admin/Publicidad/Show', [
            'campaign' => $campaign,
        ]);
    }


    // Elimina una campaña, incluyendo sus archivos PDF y registros de clics.
    public function destroy(Campaign $campaign)
    {
        // Cargar los PDFs asociados a la campaña
        $pdfs = $campaign->pdfs;

        // Eliminar archivos PDF del almacenamiento
        foreach ($pdfs as $pdf) {
            if (Storage::exists('public/publicidad/' . $pdf->filename)) {
                Storage::delete('public/publicidad/' . $pdf->filename);
            }
        }

        // Eliminar los registros de PDF y clics asociados
        AdvertisingPDF::where('campaign_id', $campaign->id)->delete();
        Click::where('campaign_id', $campaign->id)->delete();

        // Eliminar la campaña
        $campaign->delete();

        // Redirigir con un mensaje de éxito
        return redirect()->route('admin.publicidad.index')
            ->with('success', 'Campaña eliminada exitosamente.');
    }

}

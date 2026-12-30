<x-emails.layout tom="erro" situacao="Fora do ar" :titulo="$name.' parou'" :link="$resource_url" :dados="array_filter(['Endereço' => $fqdn, 'Horário' => now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')])">
Parou sozinho e não voltou em 2 minutos. Se foi você que parou, ignore este aviso.
</x-emails.layout>

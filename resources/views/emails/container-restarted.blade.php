<x-emails.layout tom="aviso" situacao="Reiniciado" :titulo="$containerName.' foi reiniciado'" :link="$url ?? base_url()" :dados="['Servidor' => $serverName, 'Horário' => now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')]">
Parou sozinho e o Coolify o ligou de novo.
@if ($containerName === 'coolify-proxy')
Os sites podem ter ficado fora do ar por alguns segundos.
@endif
</x-emails.layout>

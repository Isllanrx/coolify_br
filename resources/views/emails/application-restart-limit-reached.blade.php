<x-emails.layout tom="erro" situacao="Parado por loop" :titulo="$name.' foi parado'" :link="$resource_url" :dados="array_filter(['Reinícios' => $restart_count.' (limite '.$max_restart_count.')', 'Endereço' => $fqdn, 'Horário' => now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')])">
Reiniciou até o limite e o Coolify o desligou. Veja os logs antes de ligar de novo.
</x-emails.layout>

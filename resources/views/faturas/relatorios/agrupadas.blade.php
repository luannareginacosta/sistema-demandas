<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        h2, h3 { text-align: center; margin-top: 30px; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background-color: #f5f5f5; }
    </style>
</head>
<body>

    <h2>Relatório de Faturas Agrupadas por Entidade</h2>

    <table>
        <thead>
            <tr>
                <th>Entidade</th>
                <th>Total de Faturas</th>
                <th>Consumo Total (kWh)</th>
                <th>Valor Total (R$)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($agrupamentos as $grupo)
                <tr>
                    <td>{{ $grupo->entidade ?? 'Não Informada' }}</td>
                    <td>{{ $grupo->total_faturas }}</td>
                    <td>{{ number_format($grupo->total_consumo, 2, ',', '.') }}</td>
                    <td>R$ {{ number_format($grupo->total_valor, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>


</body>
</html>

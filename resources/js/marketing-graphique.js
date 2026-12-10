// Dashboard /marketing — graphique des nouveaux contacts (Chart.js), chargé uniquement sur le tableau de bord.
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

/**
 * Usage : <canvas data-graphique-contacts='[{"libelle":"1 déc.","libelle_long":"…","n":3}, …]'></canvas>
 * Une seule série : barres d'une teinte (orange 600, contraste >= 3:1 sur fond blanc), pas de légende.
 */
document.querySelectorAll('[data-graphique-contacts]').forEach((canvas) => {
    const serie = JSON.parse(canvas.dataset.graphiqueContacts);
    const encre = '#64748b'; // texte secondaire (slate-500)

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: serie.map((p) => p.libelle),
            datasets: [{
                data: serie.map((p) => p.n),
                backgroundColor: '#E85A2B',
                hoverBackgroundColor: '#C2461E',
                borderRadius: { topLeft: 4, topRight: 4 },
                borderSkipped: 'bottom',
                maxBarThickness: 18,
                categoryPercentage: 0.8,
                barPercentage: 0.9,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 400 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0A1628',
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    titleFont: { family: 'Inter', weight: '600' },
                    bodyFont: { family: 'Inter' },
                    callbacks: {
                        title: (elements) => serie[elements[0].dataIndex].libelle_long,
                        label: (element) => `${element.parsed.y} nouveau${element.parsed.y > 1 ? 'x' : ''} contact${element.parsed.y > 1 ? 's' : ''}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: '#e2e8f0' },
                    ticks: { color: encre, font: { family: 'Inter', size: 11 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    border: { display: false },
                    ticks: { color: encre, font: { family: 'Inter', size: 11 }, precision: 0, maxTicksLimit: 5 },
                },
            },
        },
    });
});

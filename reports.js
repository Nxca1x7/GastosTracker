document.addEventListener('DOMContentLoaded', () => {
    // 1. Render Charts (Same as before)
    const ctxTrend = document.getElementById('spendingTrendChart');
    if (ctxTrend) {
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    label: 'Daily Spending',
                    data: trendData,
                    borderColor: '#7c3aed',
                    backgroundColor: 'rgba(124, 58, 237, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#7c3aed',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                // This formats the hover tooltip with the currency symbol
                                return 'Daily Spending: ' + currencySymbol + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, grid: { display: false }, ticks: { callback: (value) => currencySymbol + value } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const ctxPie = document.getElementById('categoryPieChart');
    if (ctxPie) {
        window.pieChart = new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieData,
                    // This dynamically maps the category to its assigned color
                    backgroundColor: pieLabels.map(label => pieColorsData[label] || '#7c3aed'),
                    borderWidth: 0,
                    cutout: '65%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed !== null) {
                                    // Use the dynamic currency symbol here!
                                    label += currencySymbol + context.parsed.toLocaleString();
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
    // 3. Budget Performance Chart
    const ctxBudget = document.getElementById('budgetPerformanceChart');
    if (ctxBudget) {
        new Chart(ctxBudget, {
            type: 'doughnut',
            data: {
                labels: ['Used', 'Remaining'],
                datasets: [{
                    data: [budgetPercent, 100 - budgetPercent],
                    backgroundColor: ['#7c3aed', '#e5e7eb'],
                    borderWidth: 0,
                    cutout: '80%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // THIS IS THE FIX: Hides the "Used / Remaining" labels
                    }
                }
            }
        });
    }

    // 2. FILTER LOGIC
    const applyBtn = document.querySelector('.btn-apply');
    const catFilter = document.getElementById('reportCategoryFilter');
    const compList = document.querySelector('.comparison-list');
    const compItems = document.querySelectorAll('.comp-item');

    if (applyBtn && catFilter) {
        applyBtn.addEventListener('click', () => {
            const selectedCat = catFilter.value;

            // Filter the Comparison List
            compItems.forEach(item => {
                if (selectedCat === 'all' || item.getAttribute('data-category') === selectedCat) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });

            // Optional: If a specific category is selected, update the Pie Chart to only show that one
            if (window.pieChart) {
                if (selectedCat === 'all') {
                    window.pieChart.data.labels = pieLabels;
                    window.pieChart.data.datasets[0].data = pieData;
                } else {
                    // Find the index of the selected category in the pieLabels array
                    const index = pieLabels.indexOf(selectedCat);
                    if (index > -1) {
                        window.pieChart.data.labels = [selectedCat];
                        window.pieChart.data.datasets[0].data = [pieData[index]];
                    }
                }
                window.pieChart.update();
            }
        });
    }
});

document.addEventListener("DOMContentLoaded", function() {
    // Silently run the bill checker every time the user loads a page
    fetch('check_bills.php')
        .then(response => response.text())
        .then(data => {
            // Optional: Log to console to see it working during your demo
            console.log("Background Bill Check:", data);
            
            // Refresh the notification bell count immediately after checking!
            if (typeof refreshUnreadCount === 'function') {
                refreshUnreadCount();
            }
        })
        .catch(error => console.error('Error checking bills:', error));
}); 
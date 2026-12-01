document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Lucide Icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

      // 2. Render Bar Chart (Monthly spending overview)
    const ctxBar = document.getElementById('spendingChart');
    let spendingChartInstance = null; // Store the chart instance here

    if (ctxBar) {
        spendingChartInstance = new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: weeklyLabels, // Start with weekly data
                datasets: [{
                    label: 'Expenses',
                    data: weeklyData,
                    backgroundColor: (context) => {
                        const chart = context.chart;
                        const {ctx, chartArea} = chart;
                        if (!chartArea) return null;
                        const gradient = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                        gradient.addColorStop(0, '#4c1d95');
                        gradient.addColorStop(1, '#3b82f6'); 
                        return gradient;
                    },
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 40,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                        tooltip: {
                        backgroundColor: '#111827',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + currencySymbol + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            color: '#9ca3af',
                            callback: function(value) { return currencySymbol + value; }
                        }
                    },
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: { color: '#6b7280' }
                    }
                }
            }
        });

        // Listen for changes on the dropdown
        const chartFilter = document.getElementById('chartTimeFilter');
        if (chartFilter) {
            chartFilter.addEventListener('change', function() {
                if (this.value === 'week') {
                    spendingChartInstance.data.labels = weeklyLabels;
                    spendingChartInstance.data.datasets[0].data = weeklyData;
                    // Make bars a bit thicker for just 7 days
                    spendingChartInstance.data.datasets[0].barThickness = 40; 
                } else {
                    spendingChartInstance.data.labels = monthlyLabels;
                    spendingChartInstance.data.datasets[0].data = monthlyData;
                    // Make bars thinner so 30 days fit nicely
                    spendingChartInstance.data.datasets[0].barThickness = 'flex'; 
                }
                spendingChartInstance.update();
            });
        }
    }

    // 3. Render Doughnut Chart (Expense distribution)
    const ctxDoughnut = document.getElementById('distributionChart');
    if (ctxDoughnut) {
        new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: distLabels,
                    datasets: [{
                    data: distData,
                    backgroundColor: distColors, // <--- USE DYNAMIC COLORS HERE
                    borderWidth: 0,
                    cutout: '75%',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20,
                            font: { family: 'Inter', size: 12 },
                            color: '#4b5563'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#111827',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + currencySymbol + context.parsed.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
});

// --- Notifications Dropdown Logic ---
function toggleNotifications(event) {
    // Prevent the click from immediately closing the menu
    event.stopPropagation(); 
    
    const dropdown = document.getElementById('notifDropdown');
    dropdown.classList.toggle('active');
}

// Close the dropdown if the user clicks anywhere else on the page
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('notifDropdown');
    const isClickInside = event.target.closest('.notification-wrapper');
    
    if (dropdown && dropdown.classList.contains('active') && !isClickInside) {
        dropdown.classList.remove('active');
    }
});


// ==========================================
// ADD EXPENSE MODAL LOGIC
// ==========================================
function toggleModal(event) {
  if (event) event.preventDefault(); 
  
  const modal = document.getElementById('expenseModal');
  if (!modal) return;

  modal.classList.toggle('active');

  // Auto-fill today's date
  if (modal.classList.contains('active')) {
    const dateInput = document.getElementById('expenseDate');
    if (dateInput && !dateInput.value) {
      const today = new Date();
      const yyyy = today.getFullYear();
      const mm = String(today.getMonth() + 1).padStart(2, '0');
      const dd = String(today.getDate()).padStart(2, '0');
      dateInput.value = `${yyyy}-${mm}-${dd}`;
    }
    
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  }
}

// Wait for the DOM to load before adding the click listener to the modal
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('expenseModal');
  if (modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === this) {
        toggleModal();
      }
    });
  }
});

// ==========================================
// SET BUDGET MODAL LOGIC
// ==========================================
function toggleBudgetModal(event) {
  if (event) event.preventDefault(); 
  
  const modal = document.getElementById('budgetModal');
  if (!modal) return;

  modal.classList.toggle('active');

  if (modal.classList.contains('active')) {
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  }
}

// Close budget modal if user clicks outside the white box
document.addEventListener('DOMContentLoaded', () => {
  const budgetModal = document.getElementById('budgetModal');
  if (budgetModal) {
    budgetModal.addEventListener('click', function(e) {
      if (e.target === this) {
        toggleBudgetModal();
      }
    });
  }
});

// ==========================================
// EDIT TRANSACTION MODAL LOGIC
// ==========================================
function openEditModal(transData) {
  // 1. Get the modal and form inputs
  const modal = document.getElementById('editExpenseModal');
  
  // 2. Populate the form fields with the transaction data
  document.getElementById('edit-trans-id').value = transData.id;
  document.getElementById('edit-description').value = transData.description;
  document.getElementById('edit-amount').value = transData.amount;
  document.getElementById('edit-category').value = transData.category;
  document.getElementById('edit-date').value = transData.date;
  document.getElementById('edit-payment').value = transData.payment_method;
  document.getElementById('edit-notes').value = transData.notes;

  // 3. Show the modal
  if (modal) {
    modal.classList.add('active');
    
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  }
}

function toggleEditModal(event) {
  if (event) event.preventDefault();
  
  const modal = document.getElementById('editExpenseModal');
  if (modal) {
    modal.classList.remove('active');
  }
}

// Close the modal if user clicks outside of it
document.addEventListener('DOMContentLoaded', () => {
  const editModal = document.getElementById('editExpenseModal');
  if (editModal) {
    editModal.addEventListener('click', function(e) {
      if (e.target === this) {
        toggleEditModal();
      }
    });
  }
});

// ==========================================
// DELETE CONFIRMATION MODAL LOGIC
// ==========================================
function openDeleteModal(deleteUrl) {
  const modal = document.getElementById('deleteModal');
  const confirmBtn = document.getElementById('confirmDeleteBtn');
  
  if (modal && confirmBtn) {
    // Set the href of the delete button to the URL passed from the table
    confirmBtn.href = deleteUrl;
    
    // Show the modal
    modal.classList.add('active');
    
    // Re-initialize icons just in case
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  }
}

function toggleDeleteModal(event) {
  if (event) event.preventDefault();
  
  const modal = document.getElementById('deleteModal');
  if (modal) {
    modal.classList.remove('active');
  }
}

// Close the modal if user clicks outside of it
document.addEventListener('DOMContentLoaded', () => {
  const deleteModal = document.getElementById('deleteModal');
  if (deleteModal) {
    deleteModal.addEventListener('click', function(e) {
      if (e.target === this) {
        toggleDeleteModal();
      }
    });
  }
});

// ==========================================
// TRANSACTIONS: SEARCH, FILTER, AND SORT
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const paymentFilter = document.getElementById('paymentFilter');
    const sortFilter = document.getElementById('sortFilter');
    const tableBody = document.querySelector('.transaction-table tbody');

    // If we aren't on the transactions page, do nothing
    if (!searchInput || !tableBody) return;

        // 1. SEARCH & FILTER FUNCTION
    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const categoryValue = categoryFilter.value;
        const paymentValue = paymentFilter.value;
        
        // Get the date filter value (if it exists)
        const dateFilterElement = document.getElementById('dateFilter');
        const dateValue = dateFilterElement ? dateFilterElement.value : 'All';

        // Get all rows
        const rows = tableBody.querySelectorAll('.transaction-row');

        // Get current date boundaries for filtering
        const now = new Date();
        const startOfWeek = new Date(now.setDate(now.getDate() - now.getDay()));
        startOfWeek.setHours(0, 0, 0, 0);
        
        const startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);

        rows.forEach(row => {
            // Get the text from the specific classes we added
            const description = row.querySelector('.search-description').textContent.toLowerCase();
            const notes = row.querySelector('.search-notes').textContent.toLowerCase();
            const category = row.querySelector('.search-category').textContent.trim();
            const payment = row.querySelector('.search-payment').textContent.trim();
            
            // Get the row's date from the data attribute
            const rowDateTimestamp = parseInt(row.getAttribute('data-date')) * 1000; // convert to ms
            const rowDate = new Date(rowDateTimestamp);

            // Check if it matches the search text
            const matchesSearch = description.includes(searchTerm) || notes.includes(searchTerm);
            
            // Check if it matches the category dropdown
            const matchesCategory = categoryValue === 'All' || category === categoryValue;
            
            // Check if it matches the payment dropdown
            const matchesPayment = paymentValue === 'All' || payment === paymentValue;

            // Check if it matches the date filter
            let matchesDate = true;
            if (dateValue === 'This week') {
                matchesDate = rowDate >= startOfWeek;
            } else if (dateValue === 'This month') {
                matchesDate = rowDate >= startOfMonth;
            }

            // Show or hide the row
            if (matchesSearch && matchesCategory && matchesPayment && matchesDate) {
                row.style.display = ''; // Show
            } else {
                row.style.display = 'none'; // Hide
            }
        });
    }

    // 2. SORT FUNCTION
    function sortTable() {
        const rows = Array.from(tableBody.querySelectorAll('.transaction-row'));
        const sortValue = sortFilter.value;

        rows.sort((a, b) => {
            const valA_amt = parseFloat(a.getAttribute('data-amount'));
            const valB_amt = parseFloat(b.getAttribute('data-amount'));
            const valA_date = parseInt(a.getAttribute('data-date'));
            const valB_date = parseInt(b.getAttribute('data-date'));

            if (sortValue === 'Newest') return valB_date - valA_date;
            if (sortValue === 'Oldest') return valA_date - valB_date;
            if (sortValue === 'Highest') return valB_amt - valA_amt;
            if (sortValue === 'Lowest') return valA_amt - valB_amt;
            return 0;
        });

        // Re-append rows in the new order
        rows.forEach(row => tableBody.appendChild(row));
    }

        // 3. ATTACH EVENT LISTENERS
    if(searchInput) searchInput.addEventListener('input', filterTable);
    if(categoryFilter) categoryFilter.addEventListener('change', filterTable);
    if(paymentFilter) paymentFilter.addEventListener('change', filterTable);
    
    // ADD THIS LINE:
    const dateFilter = document.getElementById('dateFilter');
    if(dateFilter) dateFilter.addEventListener('change', filterTable);
    
    if(sortFilter) {
        sortFilter.addEventListener('change', () => {
            sortTable();
            filterTable(); // Re-apply filter after sorting
        });
    }
});

// ==========================================
// ADD CATEGORY MODAL LOGIC
// ==========================================

function toggleCategoryModal(event) {
  if (event) event.preventDefault(); 
  
  const modal = document.getElementById('createCategoryModal');
  if (!modal) return;

  modal.classList.toggle('active');

  if (modal.classList.contains('active')) {
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }
  }
}

// Close category modal if user clicks outside the white box
document.addEventListener('DOMContentLoaded', () => {
  const categoryModal = document.getElementById('createCategoryModal');
  if (categoryModal) {
    categoryModal.addEventListener('click', function(e) {
      if (e.target === this) {
        toggleCategoryModal();
      }
    });
  }
});

// ==========================================
// EDIT/DELETE CATEGORY BUDGET MODALS
// ==========================================
function openEditCategoryModal(catData) {
  document.getElementById('edit-cat-id').value = catData.id;
  document.getElementById('edit-cat-name').value = catData.category_name;
  document.getElementById('edit-cat-limit').value = catData.budget_limit;

  const modal = document.getElementById('editCategoryModal');
  if (modal) {
    modal.classList.add('active');
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }
}

function toggleEditCategoryModal() {
  const modal = document.getElementById('editCategoryModal');
  if (modal) modal.classList.remove('active');
}

function openDeleteCategoryModal(id) {
  const modal = document.getElementById('deleteCategoryModal');
  const btn = document.getElementById('confirmDeleteCatBtn');
  if (modal && btn) {
    btn.href = 'delete_category_budget.php?id=' + id;
    modal.classList.add('active');
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }
}

function toggleDeleteCategoryModal() {
  const modal = document.getElementById('deleteCategoryModal');
  if (modal) modal.classList.remove('active');
}

// Close modals if user clicks outside
document.addEventListener('DOMContentLoaded', () => {
  const editCatModal = document.getElementById('editCategoryModal');
  if (editCatModal) {
    editCatModal.addEventListener('click', function(e) {
      if (e.target === this) toggleEditCategoryModal();
    });
  }
  
  const deleteCatModal = document.getElementById('deleteCategoryModal');
  if (deleteCatModal) {
    deleteCatModal.addEventListener('click', function(e) {
      if (e.target === this) toggleDeleteCategoryModal();
    });
  }
});

// ==========================================
// CATEGORY DETAILS MODAL
// ==========================================
function openCategoryDetails(catData) {
    console.log("Opening details for:", catData.category_name);
    const modal = document.getElementById('categoryDetailsModal');
    if (!modal) return;

    // 1. Update Header
    document.getElementById('modal-cat-name').textContent = catData.category_name;
    const symbol = typeof currencySymbol !== "undefined" ? currencySymbol : "₱";
    
    document.getElementById('modal-cat-spent').textContent = symbol + parseFloat(catData.spent || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('modal-cat-limit').textContent = symbol + parseFloat(catData.budget_limit || 0).toLocaleString('en-US', {minimumFractionDigits: 2});

    // 2. Filter Transactions
    const listContainer = document.getElementById('modal-transactions-list');
    listContainer.innerHTML = ''; 

    if (typeof allTransactions === 'undefined' || allTransactions === null) {
        listContainer.innerHTML = '<p style="text-align: center; color: #ef4444; padding: 20px;">Error: Transaction data not loaded.</p>';
        modal.classList.add('active');
        return;
    }

    // ⬇️ THE FIX: Ignore capitalization and extra spaces ⬇️
    const searchCat = catData.category_name.trim().toLowerCase();
    
    const matchingTransactions = allTransactions.filter(t => {
        if (!t.category) return false;
        return t.category.trim().toLowerCase() === searchCat;
    });
    // ⬆️ ------------------------------------------------ ⬆️

    console.log("Matching transactions found:", matchingTransactions.length);

    // 3. Render List
    if (matchingTransactions.length === 0) {
        listContainer.innerHTML = '<p style="text-align: center; color: #6b7280; padding: 20px;">No expenses recorded in this category yet.</p>';
    } else {
        matchingTransactions.forEach(t => {
            const dateObj = new Date(t.date);
            const formattedDate = dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

            const itemHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 40px; height: 40px; background: #f3e8ff; color: #7c3aed; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="receipt" size="18"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600; color: #111827; font-size: 0.95rem;">${t.description}</div>
                            <div style="font-size: 0.8rem; color: #6b7280;">${formattedDate} • ${t.payment_method}</div>
                        </div>
                    </div>
                    <div style="font-weight: 700; color: #111827;">-${symbol}${parseFloat(t.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                </div>
            `;
            listContainer.innerHTML += itemHTML;
        });
    }

    // 4. Show Modal
    modal.classList.add('active');
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function toggleCategoryDetailsModal() {
    const modal = document.getElementById('categoryDetailsModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', () => {
    const catModal = document.getElementById('categoryDetailsModal');
    if (catModal) {
        catModal.addEventListener('click', function(e) {
            if (e.target === this) toggleCategoryDetailsModal();
        });
    }
});

// Marking as read when the user opens a notification 
function refreshUnreadCount() {
  fetch('get_unread_count.php')
    .then(r => r.json())
    .then(data => {
      const dot = document.querySelector('.notification-dot');
      if (dot) dot.style.display = data.count > 0 ? 'block' : 'none';
    })
    .catch(() => {});
}
document.addEventListener('DOMContentLoaded', () => {
  refreshUnreadCount();
  setInterval(refreshUnreadCount, 60000); // refresh every minute
});


document.addEventListener("DOMContentLoaded", function() {
    // 1. Fetch notifications for the bell
    fetch('get_notifications.php')
        .then(res => res.json())
        .then(data => {
            // Update the red dot
            const dot = document.querySelector('.notification-dot');
            if (dot) dot.style.display = data.unread_count > 0 ? 'block' : 'none';
            
            // Update the "3 new" badge inside the dropdown
            const badge = document.querySelector('.badge-new');
            if (badge) {
                badge.textContent = data.unread_count + ' new';
                badge.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
            }

            // Inject the HTML list
            const list = document.querySelector('.notif-list');
            if (list) list.innerHTML = data.html;
            
            // Re-run lucide to render icons in the new HTML
            if (typeof lucide !== "undefined") lucide.createIcons();
        })
        .catch(err => console.log('Error loading notifications'));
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


// ==========================================
// BACKGROUND POLLING: AUTO-UPDATER
// ==========================================
document.addEventListener("DOMContentLoaded", function() {
    
    // 1. Silently check for Bills and Reports in the background
    function runBackgroundTasks() {
        // Run the report generator
        fetch('generate_reports.php').catch(() => {});
        
        // Run the bill checker
        fetch('check_bills.php').catch(() => {});
    }

    // 2. Fetch new notifications and update the Bell
    function pollNotifications() {
        fetch('get_notifications.php')
            .then(res => res.json())
            .then(data => {
                const dot = document.querySelector('.notification-dot');
                if (dot) dot.style.display = data.unread_count > 0 ? 'block' : 'none';
                
                const badge = document.querySelector('.badge-new');
                if (badge) {
                    badge.textContent = data.unread_count + ' new';
                    badge.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
                }

                const list = document.querySelector('.notif-list');
                if (list) list.innerHTML = data.html;
                
                if (typeof lucide !== "undefined") lucide.createIcons();
            })
            .catch(err => console.log('Silent polling error:', err));
    }

    // --- EXECUTION ---
    
    // Run everything immediately when the page loads
    runBackgroundTasks();
    pollNotifications();

    // Then run it silently every 60 seconds (60,000 ms)
    setInterval(function() {
        runBackgroundTasks();
        pollNotifications();
    }, 60000); 
});
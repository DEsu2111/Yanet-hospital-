// Wait until the DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    /***** Notification Dropdown Enhancements *****/
    
    // Select the notification bell element
    const bell = document.querySelector('.notification-bell');
    
    // Create a notification dropdown container
    const notificationDropdown = document.createElement('div');
    notificationDropdown.className = 'notification-dropdown';
    
    // Inline styles for the dropdown (move these to your CSS for production)
    notificationDropdown.style.position = 'absolute';
    notificationDropdown.style.top = '20px';
    notificationDropdown.style.right = '20px';
    notificationDropdown.style.backgroundColor = '#fff';
    notificationDropdown.style.border = '1px solid #ddd';
    notificationDropdown.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
    notificationDropdown.style.padding = '10px';
    notificationDropdown.style.width = '300px';
    notificationDropdown.style.display = 'none';
    notificationDropdown.style.zIndex = '1000';
    
    // Sample notifications array (could be loaded dynamically via API)
    let notifications = [
        "Your appointment is confirmed for 10 AM tomorrow.",
        "New lab results are available for review.",
        "Your prescription is ready for pickup."
    ];
    
    // Function to render notifications in the dropdown
    function renderNotifications() {
        notificationDropdown.innerHTML = ''; // Clear any existing content
        
        if (notifications.length === 0) {
            let noNoti = document.createElement('p');
            noNoti.textContent = "No new notifications.";
            noNoti.style.fontSize = "14px";
            notificationDropdown.appendChild(noNoti);
        } else {
            notifications.forEach(function(note) {
                let p = document.createElement('p');
                p.textContent = note;
                p.style.margin = "8px 0";
                p.style.fontSize = "14px";
                notificationDropdown.appendChild(p);
            });
        }
    }
    
    // Append the dropdown to the notification bell container
    bell.appendChild(notificationDropdown);
    
    // Toggle dropdown visibility when clicking the bell
    bell.addEventListener('click', function(e) {
        e.stopPropagation();
        if (notificationDropdown.style.display === 'none' || notificationDropdown.style.display === '') {
            renderNotifications();
            notificationDropdown.style.display = 'block';
        } else {
            notificationDropdown.style.display = 'none';
        }
    });
    
    // Hide dropdown when clicking anywhere outside
    document.addEventListener('click', function() {
        if (notificationDropdown.style.display === 'block') {
            notificationDropdown.style.display = 'none';
        }
    });
    
    
    /***** Search Functionality Enhancements *****/
    
    // Define the search function globally so that it can be called from the HTML "onkeyup" attribute
    window.searchDoctor = function() {
        const input = document.getElementById('doctor-search').value;
        const filter = input.toUpperCase();
        // Assuming that each service card (or doctor card) uses the class "card"
        const cards = document.querySelectorAll('.card');
        
        cards.forEach(function(card) {
            // Look for the <h3> element inside each card (which holds the title/doctor name)
            const titleElement = card.querySelector('h3');
            if (titleElement) {
                const title = titleElement.textContent || titleElement.innerText;
                // If the title contains the filter string, show the card; otherwise hide it
                if (title.toUpperCase().indexOf(filter) > -1) {
                    card.style.display = "";
                } else {
                    card.style.display = "none";
                }
            }
        });
    };
});

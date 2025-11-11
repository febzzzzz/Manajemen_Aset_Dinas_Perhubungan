// Theme Management Script
class ThemeManager {
    constructor() {
        this.currentTheme = localStorage.getItem('theme') || 'light';
        this.init();
    }

    init() {
        // Apply saved theme
        this.applyTheme(this.currentTheme);
        
        // Create theme toggle button
        this.createToggleButton();
        
        // Listen for theme changes
        this.setupEventListeners();
    }

    createToggleButton() {
        // Check if button already exists
        if (document.getElementById('themeToggle')) return;
        
        const toggleButton = document.createElement('button');
        toggleButton.id = 'themeToggle';
        toggleButton.className = 'theme-toggle';
        toggleButton.innerHTML = this.getToggleIcon();
        toggleButton.setAttribute('aria-label', 'Toggle theme');
        toggleButton.setAttribute('title', 'Toggle Dark/Light Mode');
        
        document.body.appendChild(toggleButton);
    }

    getToggleIcon() {
        if (this.currentTheme === 'dark') {
            return '<i class="fas fa-sun"></i>';
        } else {
            return '<i class="fas fa-moon"></i>';
        }
    }

    setupEventListeners() {
        document.addEventListener('click', (e) => {
            if (e.target.closest('#themeToggle')) {
                this.toggleTheme();
            }
        });

        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (localStorage.getItem('theme') === null) {
                    this.applyTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    }

    toggleTheme() {
        this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(this.currentTheme);
        this.saveTheme();
        this.updateToggleButton();
        
        // Add animation effect
        this.animateThemeChange();
    }

    applyTheme(theme) {
        const body = document.body;
        
        if (theme === 'dark') {
            body.classList.add('dark-theme');
        } else {
            body.classList.remove('dark-theme');
        }

        this.currentTheme = theme;
        
        // Update meta theme-color for mobile browsers
        this.updateMetaThemeColor(theme);
        
        // Update charts if they exist
        this.updateChartTheme(theme);
    }

    saveTheme() {
        localStorage.setItem('theme', this.currentTheme);
    }

    updateToggleButton() {
        const button = document.getElementById('themeToggle');
        if (button) {
            button.innerHTML = this.getToggleIcon();
        }
    }

    updateMetaThemeColor(theme) {
        let metaThemeColor = document.querySelector('meta[name="theme-color"]');
        if (!metaThemeColor) {
            metaThemeColor = document.createElement('meta');
            metaThemeColor.name = 'theme-color';
            document.head.appendChild(metaThemeColor);
        }
        
        metaThemeColor.content = theme === 'dark' ? '#2d3748' : '#ffffff';
    }

    updateChartTheme(theme) {
        // Update Chart.js charts if they exist
        if (typeof Chart !== 'undefined' && window.borrowingChart) {
            const textColor = theme === 'dark' ? '#e9ecef' : '#495057';
            const gridColor = theme === 'dark' ? '#4a5568' : '#e9ecef';
            
            window.borrowingChart.options.plugins.legend.labels.color = textColor;
            window.borrowingChart.options.scales.x.ticks.color = textColor;
            window.borrowingChart.options.scales.y.ticks.color = textColor;
            window.borrowingChart.options.scales.x.grid.color = gridColor;
            window.borrowingChart.options.scales.y.grid.color = gridColor;
            
            window.borrowingChart.update();
        }
    }

    animateThemeChange() {
        const button = document.getElementById('themeToggle');
        if (button) {
            button.style.transform = 'rotate(360deg) scale(1.1)';
            setTimeout(() => {
                button.style.transform = '';
            }, 300);
        }
    }

    // Get system preference
    getSystemTheme() {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }
}

// Initialize theme manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.themeManager = new ThemeManager();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ThemeManager;
}

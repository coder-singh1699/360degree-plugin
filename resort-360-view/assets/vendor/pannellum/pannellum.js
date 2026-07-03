(function (window) {
    'use strict';

    function resolveContainer(container) {
        if (typeof container === 'string') {
            return document.getElementById(container);
        }

        return container;
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function Viewer(container, config) {
        this.container = resolveContainer(container);
        this.config = config || {};
        this.yaw = 50;
        this.pitch = 50;
        this.dragging = false;
        this.lastX = 0;
        this.lastY = 0;
        this.root = null;
        this.panorama = null;
        this.boundMove = this.onPointerMove.bind(this);
        this.boundUp = this.onPointerUp.bind(this);

        if (this.container) {
            this.create();
            this.loadPanorama(this.config.panorama || '');
        }
    }

    Viewer.prototype.create = function () {
        this.container.innerHTML = '';
        this.root = document.createElement('div');
        this.root.className = 'pnlm-container';
        this.root.setAttribute('tabindex', '0');
        this.root.setAttribute('role', 'img');
        this.root.setAttribute('aria-label', this.config.title || '360 panorama');

        this.panorama = document.createElement('div');
        this.panorama.className = 'pnlm-panorama';

        var control = document.createElement('div');
        control.className = 'pnlm-control';
        control.textContent = '360';

        this.root.appendChild(this.panorama);
        this.root.appendChild(control);
        this.container.appendChild(this.root);

        this.root.addEventListener('pointerdown', this.onPointerDown.bind(this));
        this.root.addEventListener('keydown', this.onKeyDown.bind(this));
    };

    Viewer.prototype.loadPanorama = function (imageUrl) {
        if (!this.panorama || !imageUrl) {
            return;
        }

        this.panorama.style.backgroundImage = 'url("' + imageUrl.replace(/"/g, '%22') + '")';
        this.updatePosition();
    };

    Viewer.prototype.updatePosition = function () {
        if (!this.panorama) {
            return;
        }

        this.panorama.style.backgroundPosition = this.yaw + '% ' + this.pitch + '%';
    };

    Viewer.prototype.onPointerDown = function (event) {
        this.dragging = true;
        this.lastX = event.clientX;
        this.lastY = event.clientY;
        this.root.classList.add('is-dragging');
        this.root.setPointerCapture(event.pointerId);
        window.addEventListener('pointermove', this.boundMove);
        window.addEventListener('pointerup', this.boundUp);
    };

    Viewer.prototype.onPointerMove = function (event) {
        if (!this.dragging) {
            return;
        }

        var deltaX = event.clientX - this.lastX;
        var deltaY = event.clientY - this.lastY;

        this.lastX = event.clientX;
        this.lastY = event.clientY;
        this.yaw = (this.yaw - deltaX * 0.08 + 100) % 100;
        this.pitch = clamp(this.pitch - deltaY * 0.08, 18, 82);
        this.updatePosition();
    };

    Viewer.prototype.onPointerUp = function () {
        this.dragging = false;
        this.root.classList.remove('is-dragging');
        window.removeEventListener('pointermove', this.boundMove);
        window.removeEventListener('pointerup', this.boundUp);
    };

    Viewer.prototype.onKeyDown = function (event) {
        var handled = true;

        if (event.key === 'ArrowLeft') {
            this.yaw = (this.yaw - 2 + 100) % 100;
        } else if (event.key === 'ArrowRight') {
            this.yaw = (this.yaw + 2) % 100;
        } else if (event.key === 'ArrowUp') {
            this.pitch = clamp(this.pitch - 2, 18, 82);
        } else if (event.key === 'ArrowDown') {
            this.pitch = clamp(this.pitch + 2, 18, 82);
        } else {
            handled = false;
        }

        if (handled) {
            event.preventDefault();
            this.updatePosition();
        }
    };

    Viewer.prototype.destroy = function () {
        window.removeEventListener('pointermove', this.boundMove);
        window.removeEventListener('pointerup', this.boundUp);

        if (this.container) {
            this.container.innerHTML = '';
        }
    };

    window.pannellum = window.pannellum || {};
    window.pannellum.viewer = function (container, config) {
        return new Viewer(container, config);
    };
})(window);

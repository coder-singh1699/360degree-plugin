(function () {
    'use strict';

    function parseScenes(root) {
        try {
            return JSON.parse(root.getAttribute('data-scenes') || '[]');
        } catch (error) {
            return [];
        }
    }

    function setActiveButton(buttons, activeButton) {
        buttons.forEach(function (button) {
            var isActive = button === activeButton;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    }

    function initViewer(root) {
        var scenes = parseScenes(root);
        var panoramaTarget = root.querySelector('[data-r360-panorama]');
        var titleTarget = root.querySelector('[data-r360-title]');
        var captionTarget = root.querySelector('[data-r360-caption]');
        var loading = root.querySelector('.r360-loading');
        var areaButtons = Array.prototype.slice.call(root.querySelectorAll('.r360-area-button'));
        var thumbnailButtons = Array.prototype.slice.call(root.querySelectorAll('.r360-thumbnail'));
        var viewer = null;
        var activeArea = areaButtons[0] ? areaButtons[0].getAttribute('data-r360-area') : '';

        if (!scenes.length || !panoramaTarget || !window.pannellum) {
            return;
        }

        function findScene(slug) {
            return scenes.find(function (scene) {
                return scene.slug === slug;
            }) || scenes[0];
        }

        function firstSceneInArea(area) {
            return scenes.find(function (scene) {
                return scene.areaSlug === area;
            }) || scenes[0];
        }

        function updateThumbnails(activeScene) {
            thumbnailButtons.forEach(function (button) {
                var matchesArea = button.getAttribute('data-r360-area') === activeArea;
                var isActive = button.getAttribute('data-r360-scene') === activeScene.slug;

                button.hidden = !matchesArea;
                button.classList.toggle('is-active', isActive);
            });
        }

        function renderScene(scene) {
            if (!scene) {
                return;
            }

            if (viewer && typeof viewer.destroy === 'function') {
                viewer.destroy();
            }

            if (loading) {
                loading.hidden = false;
            }

            viewer = window.pannellum.viewer(panoramaTarget, {
                panorama: scene.image,
                title: scene.title
            });

            activeArea = scene.areaSlug;

            if (titleTarget) {
                titleTarget.textContent = scene.title || '';
            }

            if (captionTarget) {
                captionTarget.textContent = scene.caption || '';
                captionTarget.hidden = !scene.caption;
            }

            areaButtons.forEach(function (button) {
                button.classList.toggle('is-active', button.getAttribute('data-r360-area') === activeArea);
                button.setAttribute('aria-selected', button.getAttribute('data-r360-area') === activeArea ? 'true' : 'false');
            });

            updateThumbnails(scene);

            if (loading) {
                loading.hidden = true;
            }
        }

        areaButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                activeArea = button.getAttribute('data-r360-area');
                setActiveButton(areaButtons, button);
                renderScene(firstSceneInArea(activeArea));
            });
        });

        thumbnailButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                renderScene(findScene(button.getAttribute('data-r360-scene')));
            });
        });

        renderScene(firstSceneInArea(activeArea));
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.r360-viewer').forEach(initViewer);
    });
})();

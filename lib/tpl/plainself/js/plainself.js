(function () {

    var DOKU_BASE_URL = document.body.dataset.baseUrl || '';
    var onHome = document.body.dataset.onHome === 'true';

    var mediaLoaded = false;

    var slot = document.getElementById('media-slot');

    /*
     * Cross-page publication selection.
     * Selections are stored in sessionStorage for this browser tab.
     */
    var selectionKey = 'plainself-publication-selection';
    var selectAll = document.getElementById('select-all-articles');
    var articleCheckboxes = document.querySelectorAll('.article-checkbox');
    var selectionForm = document.getElementById('publication-selection');
    var publicationSummary = document.getElementById('publication-summary');
    var clearSelectionButton = document.getElementById('clear-publication-selection');

    function readSelection() {
        try {
            var stored = sessionStorage.getItem(selectionKey);

            if (!stored) return [];

            var parsed = JSON.parse(stored);

            if (!Array.isArray(parsed)) return [];

            return Array.from(new Set(
                parsed.filter(function (id) {
                    return typeof id === 'string' && id.length > 0;
                })
            ));

        } catch (error) {
            console.warn('Could not read publication selection.', error);
            return [];
        }
    }

    function saveSelection(ids) {
        try {
            sessionStorage.setItem(
                selectionKey,
                JSON.stringify(Array.from(new Set(ids)))
            );
        } catch (error) {
            console.warn('Could not save publication selection.', error);
        }
    }

    function updatePublicationSummary(ids) {
        if (!publicationSummary) return;

        var count = ids.length;

        publicationSummary.textContent =
            count > 0
                ? 'Publication options · ' + count + ' selected'
                : 'Publication options';
    }

    function updatePageCheckboxes(ids) {
        var selectedSet = new Set(ids);

        articleCheckboxes.forEach(function (cb) {
            cb.checked = selectedSet.has(cb.value);
        });

        if (selectAll) {
            var boxes = Array.from(articleCheckboxes);

            selectAll.checked =
                boxes.length > 0 &&
                boxes.every(function (box) {
                    return box.checked;
                });

            selectAll.indeterminate =
                boxes.some(function (box) {
                    return box.checked;
                }) && !selectAll.checked;
        }
    }

    function updateSelectionFromPage() {
        var ids = readSelection();
        var selectedSet = new Set(ids);

        articleCheckboxes.forEach(function (cb) {
            if (cb.checked) {
                selectedSet.add(cb.value);
            } else {
                selectedSet.delete(cb.value);
            }
        });

        ids = Array.from(selectedSet);

        saveSelection(ids);
        updatePublicationSummary(ids);
    }

    if (selectionForm) {

        var savedSelection = readSelection();

        updatePageCheckboxes(savedSelection);
        updatePublicationSummary(savedSelection);

        articleCheckboxes.forEach(function (cb) {

            cb.addEventListener('change', function () {
                updateSelectionFromPage();
                updatePageCheckboxes(readSelection());
            });

        });

        if (selectAll) {

            selectAll.addEventListener('change', function () {

                articleCheckboxes.forEach(function (cb) {
                    cb.checked = selectAll.checked;
                });

                updateSelectionFromPage();
                updatePageCheckboxes(readSelection());

            });

        }

        if (clearSelectionButton) {

            clearSelectionButton.addEventListener('click', function () {

                saveSelection([]);
                updatePageCheckboxes([]);
                updatePublicationSummary([]);

            });

        }

        selectionForm.addEventListener('submit', function (e) {

            var ids = readSelection();

            if (!ids.length) {
                e.preventDefault();
                alert('Please select at least one article.');
                return;
            }

            /*
             * Remove the visible page checkboxes from the submitted form.
             * The hidden inputs below contain the complete cross-page selection.
             */
            articleCheckboxes.forEach(function (cb) {
                cb.disabled = true;
            });

            /*
             * Remove any previously generated hidden IDs.
             */
            selectionForm.querySelectorAll(
                'input[data-publication-hidden="true"]'
            ).forEach(function (input) {
                input.remove();
            });

            /*
             * Submit every selected article, including those from other pages.
             */
            ids.forEach(function (id) {

                var input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                input.setAttribute('data-publication-hidden', 'true');

                selectionForm.appendChild(input);

            });

        });

    }

    function showView(name) {

        document.querySelectorAll('[data-tab]').forEach(function (t) {

            var on = t.getAttribute('data-tab') === name;

            t.classList.toggle('active', on);

            t.setAttribute(
                'aria-selected',
                on ? 'true' : 'false'
            );

        });

        var articlesView = document.getElementById('view-articles');
        var mediaView = document.getElementById('view-media');
        if (!articlesView || !mediaView) return;

        articlesView.hidden = (name !== 'articles');
        mediaView.hidden = (name !== 'media');

        if (name === 'media' && !mediaLoaded) {

            mediaLoaded = true;

            loadMedia(DOKU_BASE_URL + 'media.php?fragment=1');

        }

    }

    function loadMedia(url) {

        if (!slot) return;

        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('Media request failed');
                return r.text();
            })
            .then(function (html) {

                slot.innerHTML = html;

                makeMediaCardsClickable();

            })
            .catch(function (error) {

                console.error(error);

                slot.innerHTML =
                    '<p class="media-error">Could not load media.</p>';

            });

    }

    function makeMediaCardsClickable() {

        var links = slot.querySelectorAll('a');

        links.forEach(function (link) {

            if (link.dataset.cardEnhanced === 'true') return;

            var item = link.closest(
                'li, .media-item, .media-card, .file, .thumb, .image, .dokuwiki div'
            );

            if (!item || !item.contains(link)) return;

            if (
                item.querySelector('a.media-card-link') ||
                item.tagName.toLowerCase() === 'a'
            ) return;

            var href = link.getAttribute('href') || '';

            if (!href) return;

            if (
                !link.querySelector('img') &&
                !link.textContent.trim()
            ) return;

            link.dataset.cardEnhanced = 'true';

            item.classList.add('media-card-clickable');

        });

    }

    if (slot) {
        slot.addEventListener('click', function (e) {

            var link = e.target.closest
                ? e.target.closest('a')
                : null;

            if (!link || !slot.contains(link)) return;

            if (
                link.target === '_blank' ||
                e.ctrlKey ||
                e.metaKey ||
                e.shiftKey ||
                e.altKey
            ) return;

            if (link.hasAttribute('data-page')) {

                e.preventDefault();

                loadMedia(
                    DOKU_BASE_URL + link.getAttribute('href')
                );

            }

        });
    }

    document.querySelectorAll('[data-tab]').forEach(function (t) {

        t.addEventListener('click', function (e) {

            var name = t.getAttribute('data-tab');

            if (name === 'articles' && !onHome) {
                return;
            }

            e.preventDefault();

            showView(name);

        });

    });

    document.querySelectorAll('[data-print]').forEach(function (btn) {

        btn.addEventListener('click', function () {
            window.print();
        });

    });

    if (DOKU_BASE_URL) {
        // Images in articles open the media detail page, like the Media tab.
        document.querySelectorAll('.article a.media').forEach(function (a) {
            var href = a.getAttribute('href') || '';
            var m = href.match(/[?&]media=([^&]+)/);
            var id = m ? decodeURIComponent(m[1]) : null;
            if (!id) {
                var p = href.match(/\/_media\/([^?#]+)/);
                if (p) id = decodeURIComponent(p[1]).replace(/\//g, ':');
            }
            if (id) {
                a.setAttribute('href', DOKU_BASE_URL + 'media-detail.php?id=' + encodeURIComponent(id));
            }
        });
    }


})();

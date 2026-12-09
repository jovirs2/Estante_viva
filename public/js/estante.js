/* Estante Viva — comportamento da interface (sem dependências) */
(() => {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Revelar seções ao rolar (some se o navegador não suportar) ---------- */
    if ('IntersectionObserver' in window && !reduceMotion) {
        const targets = $$('main .section, main .spotlight, main .callout, main .stat-row');
        if (targets.length) {
            document.documentElement.classList.add('js-reveal');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
            targets.forEach((target) => { target.classList.add('reveal'); observer.observe(target); });
        }
    }

    /* ---------- Avisos ---------- */
    $$('.flash').forEach((flash) => {
        const close = () => {
            flash.classList.add('is-leaving');
            setTimeout(() => flash.remove(), 320);
        };
        $('button', flash)?.addEventListener('click', close);
        setTimeout(close, flash.classList.contains('flash--erro') ? 9000 : 6000);
    });

    /* ---------- Navegação móvel e menu da conta ---------- */
    const navToggle = $('#nav-toggle');
    const mainNav = $('#main-nav');
    navToggle?.addEventListener('click', () => {
        const open = mainNav.classList.toggle('is-open');
        navToggle.setAttribute('aria-expanded', String(open));
    });

    $$('details.menu').forEach((menu) => {
        document.addEventListener('click', (event) => {
            if (!menu.contains(event.target)) menu.open = false;
        });
        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                menu.open = false;
                $('summary', menu)?.focus();
            }
        });
    });

    /* ---------- Busca com sugestões ---------- */
    const searchBox = $('[data-suggest-url]');
    if (searchBox) {
        const input = $('input[type="search"]', searchBox);
        const url = searchBox.dataset.suggestUrl;
        let list = null;
        let timer = null;
        let active = -1;

        const close = () => {
            list?.remove();
            list = null;
            active = -1;
            input.setAttribute('aria-expanded', 'false');
        };

        const render = (items) => {
            close();
            if (!items.length) return;
            list = document.createElement('div');
            list.className = 'suggest';
            list.setAttribute('role', 'listbox');
            items.forEach((item) => {
                const link = document.createElement('a');
                link.href = item.url;
                link.setAttribute('role', 'option');
                const title = document.createElement('strong');
                title.textContent = item.title;
                const meta = document.createElement('span');
                meta.textContent = [item.author, item.genre, item.price].filter(Boolean).join(' · ');
                link.append(title, meta);
                list.append(link);
            });
            searchBox.append(list);
            input.setAttribute('aria-expanded', 'true');
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const term = input.value.trim();
            if (term.length < 2) return close();
            timer = setTimeout(async () => {
                try {
                    const response = await fetch(`${url}?q=${encodeURIComponent(term)}`, { headers: { Accept: 'application/json' } });
                    if (response.ok) render(await response.json());
                } catch (error) {
                    close();
                }
            }, 180);
        });

        input.addEventListener('keydown', (event) => {
            if (!list) return;
            const links = $$('a', list);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                active = (active + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
                links.forEach((link, index) => link.classList.toggle('is-active', index === active));
            } else if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                links[active].click();
            } else if (event.key === 'Escape') {
                close();
            }
        });

        document.addEventListener('click', (event) => {
            if (!searchBox.contains(event.target)) close();
        });
    }

    /* ---------- Prateleiras com rolagem ---------- */
    $$('.shelf-row').forEach((row) => {
        const track = $('.shelf-track', row);
        const prev = $('.shelf-nav--prev', row);
        const next = $('.shelf-nav--next', row);
        if (!track || !prev || !next) return;
        const update = () => {
            prev.hidden = track.scrollLeft < 8;
            next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
        };
        const step = (direction) => track.scrollBy({ left: direction * track.clientWidth * 0.85, behavior: reduceMotion ? 'auto' : 'smooth' });
        prev.addEventListener('click', () => step(-1));
        next.addEventListener('click', () => step(1));
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });

    /* ---------- Filtros no celular ---------- */
    const filtersToggle = $('[data-filters-toggle]');
    filtersToggle?.addEventListener('click', () => {
        const open = $('#filters').classList.toggle('is-open');
        filtersToggle.setAttribute('aria-expanded', String(open));
    });
    $$('[data-autosubmit]').forEach((field) => field.addEventListener('change', () => field.form.submit()));

    /* ---------- Confirmação antes de ações destrutivas ---------- */
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    /* ---------- Atalhos que preenchem um campo ---------- */
    $$('[data-fill]').forEach((button) => {
        button.addEventListener('click', () => {
            const field = $(button.dataset.fill);
            if (!field) return;
            field.value = button.dataset.text || '';
            field.focus();
        });
    });

    /* ---------- Copiar link ---------- */
    $$('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const original = button.textContent;
            try {
                await navigator.clipboard.writeText(button.dataset.copy || window.location.href);
                button.textContent = 'Link copiado';
            } catch (error) {
                button.textContent = 'Copie pelo endereço do navegador';
            }
            setTimeout(() => { button.textContent = original; }, 2200);
        });
    });

    /* ---------- Estúdio: prévia da capa, preço e contadores ---------- */
    const preview = $('[data-cover-preview]');
    if (preview) {
        const glyphs = JSON.parse(preview.dataset.glyphs || '{}');
        const titleField = $('[data-bind="title"]');
        const genreField = $('[data-bind="genre"]');
        const titleTarget = $('.cover__title', preview);
        const genreTarget = $('[data-preview-genre]', preview);
        const glyphTarget = $('.cover__glyph', preview);

        const sync = () => {
            if (titleField && titleTarget) titleTarget.textContent = titleField.value.trim() || 'Sem título';
            if (genreField) {
                if (genreTarget) genreTarget.textContent = genreField.value || 'Sem gênero';
                if (glyphTarget) glyphTarget.textContent = glyphs[genreField.value] || '❦';
            }
        };
        titleField?.addEventListener('input', sync);
        genreField?.addEventListener('change', sync);
        $$('input[name="cover_tone"]').forEach((radio) => radio.addEventListener('change', () => {
            preview.dataset.tone = radio.value;
        }));
        sync();
    }

    const coverInput = $('[data-cover-file]');
    coverInput?.addEventListener('change', () => {
        const file = coverInput.files?.[0];
        const target = $('[data-cover-preview]');
        if (!file || !target) return;
        let img = $('img', target);
        if (!img) {
            img = document.createElement('img');
            img.alt = '';
            target.prepend(img);
        }
        img.src = URL.createObjectURL(file);
        target.classList.add('cover--img');
    });

    const priceField = $('#price-field');
    if (priceField) {
        const radios = $$('input[name="offer_type"]');
        const toggle = () => {
            const paid = radios.find((radio) => radio.checked)?.value === 'story';
            priceField.hidden = !paid;
        };
        radios.forEach((radio) => radio.addEventListener('change', toggle));
        toggle();
    }

    $$('[data-count-for]').forEach((counter) => {
        const field = document.getElementById(counter.dataset.countFor);
        if (!field) return;
        const update = () => { counter.textContent = String(field.value.length); };
        field.addEventListener('input', update);
        update();
    });

    /* ---------- Editor de capítulo ---------- */
    const writer = $('[data-writer]');
    if (writer) {
        const body = $('[data-writer-body]', writer);
        const words = $('[data-word-count]', writer);
        const minutes = $('[data-read-time]', writer);
        let dirty = false;

        const count = () => {
            const total = (body.value.trim().match(/\S+/g) || []).length;
            if (words) words.textContent = total.toLocaleString('pt-BR');
            if (minutes) minutes.textContent = String(Math.max(1, Math.ceil(total / 200)));
        };
        body.addEventListener('input', () => { dirty = true; count(); });
        $$('input, textarea', writer).forEach((field) => field.addEventListener('input', () => { dirty = true; }));
        writer.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', (event) => {
            if (dirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                writer.requestSubmit();
            }
        });
        count();

        /* Cópia de segurança local: se a aba fechar antes de salvar, o texto pode ser recuperado. */
        const title = $('input[name="title"]', writer);
        const backupKey = `estante-viva:rascunho:${window.location.pathname}`;
        const readBackup = () => {
            try { return JSON.parse(localStorage.getItem(backupKey) || 'null'); } catch (error) { return null; }
        };
        const saved = readBackup();
        if (saved && typeof saved.body === 'string') {
            if (saved.body === body.value) {
                try { localStorage.removeItem(backupKey); } catch (error) { /* modo privado */ }
            } else if (saved.body.trim() !== '') {
                const banner = document.createElement('div');
                banner.className = 'restore-banner';
                banner.innerHTML = '<span>Encontramos uma versão deste capítulo que não chegou a ser salva.</span>';
                const restore = document.createElement('button');
                restore.type = 'button';
                restore.className = 'btn btn--sm';
                restore.textContent = 'Restaurar';
                const discard = document.createElement('button');
                discard.type = 'button';
                discard.className = 'btn btn--ghost btn--sm';
                discard.textContent = 'Descartar';
                restore.addEventListener('click', () => {
                    body.value = saved.body;
                    if (title && saved.title) title.value = saved.title;
                    dirty = true;
                    count();
                    banner.remove();
                });
                discard.addEventListener('click', () => {
                    try { localStorage.removeItem(backupKey); } catch (error) { /* modo privado */ }
                    banner.remove();
                });
                banner.append(restore, discard);
                (writer.closest('.writer-layout') || writer).before(banner);
            }
        }
        setInterval(() => {
            if (!dirty) return;
            try { localStorage.setItem(backupKey, JSON.stringify({ title: title?.value || '', body: body.value, at: Date.now() })); } catch (error) { /* modo privado */ }
        }, 4000);
    }

    /* ---------- O Bibliotecário (assistente de escrita, Groq) ---------- */
    $$('[data-assistant]').forEach((panel) => {
        const url = panel.dataset.url;
        const storyId = panel.dataset.story;
        const source = panel.dataset.source ? $(panel.dataset.source) : null;
        const target = panel.dataset.target ? $(panel.dataset.target) : null;
        const out = $('[data-ai-out]', panel);
        const status = $('[data-ai-status]', panel);
        const output = $('[data-ai-text]', panel);
        const instruction = $('[data-ai-instruction]', panel);
        const insertBtn = $('[data-ai-insert]', panel);
        const replaceBtn = $('[data-ai-replace]', panel);
        const useBtn = $('[data-ai-use]', panel);
        const copyBtn = $('[data-ai-copy]', panel);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        let current = { action: null, range: null, text: '' };

        const fire = (field) => field.dispatchEvent(new Event('input', { bubbles: true }));
        const setBusy = (busy) => $$('[data-ai]', panel).forEach((button) => { button.disabled = busy; });

        const showApply = (action) => {
            if (insertBtn) insertBtn.hidden = !['continuar', 'paragrafo', 'descricao'].includes(action);
            if (replaceBtn) replaceBtn.hidden = action !== 'melhorar';
            if (useBtn) useBtn.hidden = action !== 'sinopse';
        };

        $$('[data-ai]', panel).forEach((button) => {
            button.addEventListener('click', async () => {
                const action = button.dataset.ai;
                let selection = '';
                let range = null;
                if (source) {
                    range = [source.selectionStart, source.selectionEnd];
                    selection = source.value.slice(range[0], range[1]).trim();
                }
                if (['melhorar', 'paragrafo', 'descricao'].includes(action) && !selection) {
                    out.hidden = false;
                    showApply(null);
                    status.textContent = 'Selecione palavras ou um trecho no capítulo e clique novamente.';
                    output.textContent = '';
                    return;
                }

                out.hidden = false;
                showApply(null);
                status.textContent = 'O Bibliotecário está pensando…';
                output.textContent = '';
                setBusy(true);

                try {
                    const selectedTextOnly = ['melhorar', 'paragrafo', 'descricao'].includes(action);
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({
                            action,
                            story_id: storyId ? Number(storyId) : null,
                            text: source && !selectedTextOnly ? source.value : '',
                            selection,
                            instruction: instruction?.value || '',
                        }),
                    });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                        throw new Error(data.message || first || 'Não foi possível falar com o Bibliotecário.');
                    }
                    current = { action, range, text: data.text };
                    status.textContent = 'Sugestão do Bibliotecário. Você decide se usa.';
                    output.textContent = data.text;
                    showApply(action);
                } catch (error) {
                    status.textContent = error.message;
                    output.textContent = '';
                } finally {
                    setBusy(false);
                }
            });
        });

        insertBtn?.addEventListener('click', () => {
            if (!source || !current.text) return;
            if (['paragrafo', 'descricao'].includes(current.action) && current.range) {
                const [, end] = current.range;
                const before = source.value.slice(0, end).replace(/\s+$/, '');
                const after = source.value.slice(end).replace(/^\s+/, '');
                const prefix = before === '' ? '' : '\n\n';
                const suffix = after === '' ? '' : '\n\n';
                source.value = before + prefix + current.text + suffix + after;
                fire(source);
                source.focus();
                status.textContent = 'Sugestão inserida após a seleção. Revise e salve o capítulo.';
                return;
            }

            const base = source.value.replace(/\s+$/, '');
            const glue = /[.!?…"”»]$/.test(base) || base === '' ? '\n\n' : ' ';
            source.value = base + glue + current.text;
            fire(source);
            source.focus();
            source.scrollTop = source.scrollHeight;
            status.textContent = 'Trecho inserido no fim do capítulo. Lembre-se de salvar.';
        });

        replaceBtn?.addEventListener('click', () => {
            if (!source || !current.range || !current.text) return;
            const [start, end] = current.range;
            source.value = source.value.slice(0, start) + current.text + source.value.slice(end);
            fire(source);
            source.focus();
            status.textContent = 'Trecho substituído. Lembre-se de salvar.';
        });

        useBtn?.addEventListener('click', () => {
            if (!target || !current.text) return;
            target.value = current.text.slice(0, 1200);
            fire(target);
            status.textContent = 'Sinopse aplicada ao campo. Revise e salve.';
        });

        copyBtn?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(current.text || output.textContent);
                status.textContent = 'Copiado.';
            } catch (error) {
                status.textContent = 'Não consegui copiar. Selecione o texto e use Ctrl+C.';
            }
        });
    });

    /* ---------- Ateliê de ideias ---------- */
    const seed = $('#seed');
    const seedCount = $('[data-seed-count]');
    seed?.addEventListener('input', () => { if (seedCount) seedCount.textContent = String(seed.value.length); });

    $$('[data-direction]').forEach((button) => {
        button.addEventListener('click', () => {
            const synopsis = $('#workshop-synopsis');
            if (synopsis) synopsis.value = button.dataset.synopsis || '';
            $$('[data-direction]').forEach((other) => {
                other.classList.toggle('is-selected', other === button);
                other.setAttribute('aria-pressed', String(other === button));
            });
        });
    });

    $$('[data-title]').forEach((button) => {
        button.addEventListener('click', () => {
            const title = $('#story-title');
            if (title) {
                title.value = button.dataset.title || '';
                title.focus();
            }
        });
    });

    $('[data-insert-opening]')?.addEventListener('click', (event) => {
        const draft = $('#draft-content');
        const opening = event.currentTarget.dataset.opening || '';
        if (draft && opening) {
            draft.value = draft.value.trim() ? `${draft.value.trim()}\n\n${opening}` : opening;
            draft.dispatchEvent(new Event('input', { bubbles: true }));
            draft.focus();
        }
    });

    const draft = $('#draft-content');
    const draftWords = $('[data-draft-words]');
    const updateDraftWords = () => {
        if (draft && draftWords) draftWords.textContent = String((draft.value.trim().match(/\S+/g) || []).length);
    };
    draft?.addEventListener('input', updateDraftWords);
    updateDraftWords();

    /* ---------- Leitor ---------- */
    const reader = $('.reader');
    if (reader) {
        const root = document.documentElement;
        const storeKey = 'estante-viva:leitor';
        const defaults = { theme: 'papel', size: 1.2, font: 'serif', width: 38 };
        let prefs = { ...defaults };
        try {
            prefs = { ...defaults, ...(JSON.parse(localStorage.getItem(storeKey) || '{}')) };
        } catch (error) {
            prefs = { ...defaults };
        }

        const save = () => {
            try { localStorage.setItem(storeKey, JSON.stringify(prefs)); } catch (error) { /* modo privado */ }
        };

        const apply = () => {
            root.dataset.readerTheme = prefs.theme;
            root.dataset.readerFont = prefs.font;
            reader.style.setProperty('--r-size', `${prefs.size}rem`);
            reader.style.setProperty('--r-width', `${prefs.width}rem`);
            $$('[data-pref]').forEach((button) => {
                const [key, value] = button.dataset.pref.split(':');
                if (key === 'theme' || key === 'font') button.setAttribute('aria-pressed', String(prefs[key] === value));
            });
        };

        $$('[data-pref]').forEach((button) => {
            button.addEventListener('click', () => {
                const [key, value] = button.dataset.pref.split(':');
                if (key === 'size') prefs.size = Math.min(1.9, Math.max(0.95, +(prefs.size + (value === 'up' ? 0.1 : -0.1)).toFixed(2)));
                else if (key === 'width') prefs.width = value === 'wide' ? 46 : value === 'narrow' ? 32 : 38;
                else prefs[key] = value;
                save();
                apply();
            });
        });
        apply();

        const panel = $('#reader-panel');
        const panelButton = $('[data-open-panel]');
        panelButton?.addEventListener('click', () => {
            panel.hidden = !panel.hidden;
            panelButton.setAttribute('aria-expanded', String(!panel.hidden));
        });

        const toc = $('#reader-toc');
        const scrim = $('#reader-scrim');
        const setToc = (open) => {
            toc.hidden = !open;
            scrim.hidden = !open;
            if (open) $('a', toc)?.focus();
        };
        $('[data-open-toc]')?.addEventListener('click', () => setToc(true));
        $('[data-close-toc]')?.addEventListener('click', () => setToc(false));
        scrim?.addEventListener('click', () => setToc(false));

        const bar = $('.reader-progress i');
        const article = $('.reader-article');
        const progress = () => {
            if (!bar || !article) return;
            const rect = article.getBoundingClientRect();
            const total = rect.height - window.innerHeight * 0.6;
            const done = Math.min(1, Math.max(0, -rect.top / Math.max(total, 1)));
            bar.style.width = `${(done * 100).toFixed(1)}%`;
        };
        window.addEventListener('scroll', progress, { passive: true });
        window.addEventListener('resize', progress);
        progress();

        document.addEventListener('keydown', (event) => {
            if (event.target.closest?.('input, textarea, select')) return;
            if (event.key === 'Escape') {
                setToc(false);
                if (panel) panel.hidden = true;
            }
            const prevLink = $('[data-prev-chapter]');
            const nextLink = $('[data-next-chapter]');
            if (event.key === 'ArrowLeft' && prevLink) prevLink.click();
            if (event.key === 'ArrowRight' && nextLink) nextLink.click();
        });
    }
})();

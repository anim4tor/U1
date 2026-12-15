<?php

use Kirby\Toolkit\Str;

return function ($page, $kirby, $site) {
    $filterIndustry   = get('industry');
    $filterSpace      = get('space');
    $filterSolution   = get('solution') ?? get('solutions');
    $filterProduction = get('production');
    $filterHash       = get('hash') ?? get('tag');
    $filterYear       = get('year') ?? get('rok');
    $filterClient     = get('client') ?? get('klient');
    $filterGeneric    = get('filter');
    $filterSearch     = trim((string)(get('search') ?? get('q') ?? ''));

    $allProjects = collection('Projects');
    
    // 1. Collect ONLY project photos / gallery / covers — EXCLUDE logos & testimonials
    $allImages = $allProjects->images()->filter(function ($file) {
        return $file->template() !== 'logo' && $file->extension() !== 'svg';
    });
    
    // Helper to merge, clean and deduplicate tags by slug
    $extractTags = function(...$tagArrays) {
        $map = [];
        foreach ($tagArrays as $tags) {
            foreach ($tags as $tag) {
                $trimmed = trim((string)$tag);
                if ($trimmed !== '') {
                    $slug = Str::slug($trimmed);
                    if ($slug !== '' && !isset($map[$slug])) {
                        $map[$slug] = $trimmed;
                    }
                }
            }
        }
        asort($map, SORT_NATURAL | SORT_FLAG_CASE);

        $result = [];
        foreach ($map as $slug => $text) {
            $result[] = [
                'text' => $text,
                'slug' => $slug
            ];
        }
        return $result;
    };

    // Helper to parse parameter into array of slugs
    $parseSlugs = function($val) {
        if (empty($val)) return [];
        if (is_array($val)) {
            $slugs = [];
            foreach ($val as $v) {
                foreach (explode(',', (string)$v) as $sub) {
                    $s = Str::slug(trim($sub));
                    if ($s !== '') $slugs[] = $s;
                }
            }
            return array_values(array_unique($slugs));
        }
        $slugs = [];
        foreach (explode(',', (string)$val) as $sub) {
            $s = Str::slug(trim($sub));
            if ($s !== '') $slugs[] = $s;
        }
        return array_values(array_unique($slugs));
    };

    // 2. Fetch available options from all projects and image tags
    $industries = $extractTags(
        $allProjects->pluck('industry', ',', true),
        $allImages->pluck('industry', ',', true)
    );

    $spaces = $extractTags(
        $allProjects->pluck('space', ',', true),
        $allImages->pluck('space', ',', true)
    );

    // Canonical Solution pages lookup (supports slug, services/slug, or Czech title)
    $solutionPagesByKey = [];
    $solutionAliases = [
        'nabytek-na-miru'       => 'interior-tailoring',
        'projektovy-management' => 'project-management',
    ];
    if ($servicesPage = $site->find('services')) {
        foreach ($servicesPage->children()->listed() as $sp) {
            if ($sp->category()->value() === 'Obory a prostory') continue;
            $solutionPagesByKey[$sp->slug()] = $sp;
            $solutionPagesByKey[$sp->id()] = $sp;
            $solutionPagesByKey[Str::slug($sp->title()->value())] = $sp;
        }
    }
    $resolveSolutionSlug = function($raw) use ($solutionPagesByKey, $solutionAliases) {
        $v = trim((string)$raw);
        if ($v === '') return null;
        if (isset($solutionPagesByKey[$v])) return $solutionPagesByKey[$v]->slug();
        $clean = Str::slug(preg_replace('#^services/#i', '', $v));
        if (isset($solutionAliases[$clean])) $clean = $solutionAliases[$clean];
        if (isset($solutionPagesByKey[$clean])) return $solutionPagesByKey[$clean]->slug();
        return $clean !== '' ? $clean : null;
    };

    $solutionMap = [];
    foreach ($allProjects as $proj) {
        foreach ($proj->solutions()->split(',') as $rawSol) {
            $sSlug = $resolveSolutionSlug($rawSol);
            if (!$sSlug) continue;
            if (!isset($solutionMap[$sSlug])) {
                $solutionMap[$sSlug] = isset($solutionPagesByKey[$sSlug])
                    ? $solutionPagesByKey[$sSlug]->title()->value()
                    : trim((string)$rawSol);
            }
        }
    }
    asort($solutionMap, SORT_NATURAL | SORT_FLAG_CASE);
    $solutions = [];
    foreach ($solutionMap as $slug => $text) {
        $solutions[] = ['text' => $text, 'slug' => $slug];
    }

    $clients = $extractTags(
        $allProjects->pluck('client', null, true)
    );

    $productions = $extractTags(
        $allProjects->pluck('production', ',', true)
    );

    $hashes = $extractTags(
        $allProjects->pluck('hash', ',', true),
        $allImages->pluck('tags', ',', true)
    );

    // Safe year extractor helper
    $getYear = function($p) {
        if (!$p) return null;
        try {
            $f = $p->date();
            if (!$f || !$f->isNotEmpty()) return null;
            $raw = trim((string)$f->value());
            if (preg_match('/^(\d{4})/', $raw, $m)) {
                return $m[1];
            }
            $y = $f->toDate('Y');
            return $y ? (string)$y : null;
        } catch (\Throwable $e) {
            return null;
        }
    };

    // Extract years from project dates
    $yearMap = [];
    foreach ($allProjects as $proj) {
        $y = $getYear($proj);
        if ($y) $yearMap[$y] = $y;
    }
    krsort($yearMap, SORT_NUMERIC);
    $years = [];
    foreach ($yearMap as $y => $val) {
        $years[] = [
            'text' => (string)$val,
            'slug' => (string)$y
        ];
    }

    $filterIndustrySlugs   = $parseSlugs($filterIndustry);
    $filterSpaceSlugs      = $parseSlugs($filterSpace);
    $filterSolutionSlugs   = $parseSlugs($filterSolution);
    $filterClientSlugs     = $parseSlugs($filterClient);
    $filterProductionSlugs = $parseSlugs($filterProduction);
    $filterHashSlugs       = $parseSlugs($filterHash);
    $filterYearSlugs       = $parseSlugs($filterYear);
    $genericSlugs         = $parseSlugs($filterGeneric);

    $hasTagFilter = !empty($filterIndustrySlugs) || !empty($filterSpaceSlugs) || !empty($filterSolutionSlugs) || !empty($filterClientSlugs) || !empty($filterProductionSlugs) || !empty($filterHashSlugs) || !empty($filterYearSlugs) || !empty($genericSlugs);
    $hasSearch    = !empty($filterSearch);
    $isFiltered   = $hasTagFilter || $hasSearch;
    $filteredImages = null;
    $projects     = $allProjects;

    // Filter projects if search is active
    if ($hasSearch) {
        $projects = $projects->search($filterSearch, 'title|client|industry|space|solutions|production|hash|architect|location|intro');
    }

    // Filter projects by client if active
    if (!empty($filterClientSlugs)) {
        $projects = $projects->filter(function($p) use ($filterClientSlugs) {
            $clientSlug = Str::slug(trim((string)$p->client()->value()));
            return $clientSlug !== '' && in_array($clientSlug, $filterClientSlugs, true);
        });
    }

    // Filter projects by year if active
    if (!empty($filterYearSlugs)) {
        $projects = $projects->filter(function($p) use ($filterYearSlugs, $getYear) {
            $y = $getYear($p);
            return $y && in_array((string)$y, $filterYearSlugs);
        });
    }

    // Filter projects by solution if active
    if (!empty($filterSolutionSlugs)) {
        $resolvedFilterSolSlugs = array_values(array_filter(array_map($resolveSolutionSlug, $filterSolutionSlugs)));
        $projects = $projects->filter(function($p) use ($resolvedFilterSolSlugs, $resolveSolutionSlug) {
            $projSols = array_values(array_filter(array_map($resolveSolutionSlug, $p->solutions()->split(','))));
            return !empty(array_intersect($resolvedFilterSolSlugs, $projSols));
        });
    }

    // Accent-insensitive normalization helper
    $normalizeText = function($str) {
        return mb_strtolower(Str::ascii(trim((string)$str)));
    };

    // Quick filter topics (configurable in Kirby Panel, defaults match client prototype)
    $defaultQuickFilters = ['Kuchyně', 'Recepce', 'Meeting roomy', 'Lobby', 'Openspace', 'Ordinace', 'Bar', 'Fokus zóny'];
    $configuredQuick = ($page && $page->quickFilters()->isNotEmpty())
        ? array_values(array_filter(array_map('trim', $page->quickFilters()->split(','))))
        : $defaultQuickFilters;

    // 3. Filter ONLY images matching active tags or search
    if ($isFiltered) {
        $normFilterSearch = $normalizeText($filterSearch);
        $resolvedFilterSolSlugs = array_values(array_filter(array_map($resolveSolutionSlug, $filterSolutionSlugs)));
        $filteredImages = $allImages->filter(function ($image) use (
            $filterIndustrySlugs, $filterSpaceSlugs, $resolvedFilterSolSlugs, $filterClientSlugs, $filterProductionSlugs, $filterHashSlugs, $filterYearSlugs, $genericSlugs, $filterSearch, $normFilterSearch, $getYear, $normalizeText, $resolveSolutionSlug, $solutionPagesByKey
        ) {
            $imageIndustries = array_map([Str::class, 'slug'], $image->industry()->split(','));
            $imageSpaces     = array_map([Str::class, 'slug'], $image->space()->split(','));
            $imageTags       = array_map([Str::class, 'slug'], $image->tags()->split(','));

            $parent          = $image->parent();
            $projIndustries  = $parent ? array_map([Str::class, 'slug'], $parent->industry()->split(',')) : [];
            $projSpaces      = $parent ? array_map([Str::class, 'slug'], $parent->space()->split(',')) : [];
            $projSolutions   = $parent ? array_values(array_filter(array_map($resolveSolutionSlug, $parent->solutions()->split(',')))) : [];
            $projSolutionTitles = array_map(fn($sl) => isset($solutionPagesByKey[$sl]) ? $solutionPagesByKey[$sl]->title()->value() : $sl, $projSolutions);
            $projProductions = $parent ? array_map([Str::class, 'slug'], $parent->production()->split(',')) : [];
            $projHashes      = $parent ? array_map([Str::class, 'slug'], $parent->hash()->split(',')) : [];
            $projYear        = $getYear($parent);

            $allIndustries  = array_unique(array_filter(array_merge($imageIndustries, $projIndustries)));
            $allSpaces      = array_unique(array_filter(array_merge($imageSpaces, $projSpaces)));
            $allSolutions   = array_unique(array_filter($projSolutions));
            $allProductions = array_unique(array_filter($projProductions));
            $allHashes      = array_unique(array_filter(array_merge($imageTags, $projHashes)));

            // Search filter check on image / parent project (accent-insensitive)
            if (!empty($filterSearch)) {
                $rawHaystack =
                    ($parent ? $parent->title()->value() . ' ' . $parent->client()->value() . ' ' . $parent->industry()->value() . ' ' . $parent->space()->value() . ' ' . implode(' ', $projSolutionTitles) . ' ' . $parent->production()->value() . ' ' . $parent->hash()->value() . ' ' . $parent->location()->value() . ' ' . $parent->architect()->value() . ' ' . $parent->intro()->value() . ' ' . ($projYear ?? '') . ' ' : '') .
                    $image->caption()->value() . ' ' .
                    $image->industry()->value() . ' ' .
                    $image->space()->value() . ' ' .
                    $image->tags()->value();
                if (!str_contains($normalizeText($rawHaystack), $normFilterSearch)) {
                    return false;
                }
            }

            // Industry multiselect
            if (!empty($filterIndustrySlugs) && empty(array_intersect($filterIndustrySlugs, $allIndustries))) {
                return false;
            }

            // Space multiselect
            if (!empty($filterSpaceSlugs) && empty(array_intersect($filterSpaceSlugs, $allSpaces))) {
                return false;
            }

            // Solution multiselect
            if (!empty($resolvedFilterSolSlugs) && empty(array_intersect($resolvedFilterSolSlugs, $allSolutions))) {
                return false;
            }

            // Production multiselect
            if (!empty($filterProductionSlugs) && empty(array_intersect($filterProductionSlugs, $allProductions))) {
                return false;
            }

            // Hash multiselect
            if (!empty($filterHashSlugs) && empty(array_intersect($filterHashSlugs, $allHashes))) {
                return false;
            }

            // Client multiselect
            if (!empty($filterClientSlugs)) {
                $clientSlug = $parent ? Str::slug(trim((string)$parent->client()->value())) : '';
                if ($clientSlug === '' || !in_array($clientSlug, $filterClientSlugs, true)) {
                    return false;
                }
            }

            // Year multiselect
            if (!empty($filterYearSlugs) && (!$projYear || !in_array($projYear, $filterYearSlugs))) {
                return false;
            }

            // Generic legacy filter
            if (!empty($genericSlugs)) {
                $allCombined = array_merge($allIndustries, $allSpaces, $allSolutions, $allProductions, $allHashes);
                if ($projYear) $allCombined[] = $projYear;
                if (empty(array_intersect($genericSlugs, $allCombined))) {
                    return false;
                }
            }

            return true;
        });
    }

    // 4. Build Active Tokens with Individual Remove URLs
    $activeTokens = [];
    $baseUrl = $page ? $page->url() : url('projects');
    $currentQuery = [];
    if (!empty($filterIndustrySlugs))   $currentQuery['industry']   = implode(',', $filterIndustrySlugs);
    if (!empty($filterSpaceSlugs))      $currentQuery['space']      = implode(',', $filterSpaceSlugs);
    if (!empty($filterClientSlugs))     $currentQuery['client']     = implode(',', $filterClientSlugs);
    if (!empty($filterSolutionSlugs))   $currentQuery['solution']   = implode(',', $filterSolutionSlugs);
    if (!empty($filterProductionSlugs)) $currentQuery['production'] = implode(',', $filterProductionSlugs);
    if (!empty($filterHashSlugs))       $currentQuery['hash']       = implode(',', $filterHashSlugs);
    if (!empty($filterYearSlugs))       $currentQuery['year']       = implode(',', $filterYearSlugs);
    if (!empty($genericSlugs))         $currentQuery['filter']     = implode(',', $genericSlugs);
    if ($filterSearch)                 $currentQuery['search']     = $filterSearch;

    $findLabel = function($items, $val) {
        $slug = Str::slug($val);
        foreach ($items as $it) {
            if (($it['slug'] ?? '') === $slug || ($it['text'] ?? '') === $val) {
                $txt = $it['text'] ?? $it['name'] ?? $val;
                return Str::ucfirst($txt);
            }
        }
        return Str::ucfirst(str_replace(['-', '_'], ' ', $val));
    };

    // Build token helper for multi-slug params
    $buildTokens = function($slugs, $paramName, $optionsList, $prefix = '') use (&$activeTokens, $currentQuery, $baseUrl, $findLabel) {
        foreach ($slugs as $slug) {
            $remaining = array_values(array_diff($slugs, [$slug]));
            $q = $currentQuery;
            if (!empty($remaining)) {
                $q[$paramName] = implode(',', $remaining);
            } else {
                unset($q[$paramName]);
            }
            $lbl = $findLabel($optionsList, $slug);
            $activeTokens[] = [
                'param'     => $paramName,
                'slug'      => $slug,
                'label'     => $prefix . $lbl,
                'removeUrl' => $baseUrl . (!empty($q) ? '?' . http_build_query($q) : '')
            ];
        }
    };

    $buildTokens($filterSpaceSlugs, 'space', $spaces);
    $buildTokens($filterIndustrySlugs, 'industry', $industries);
    $buildTokens($filterClientSlugs, 'client', $clients);
    $buildTokens($filterSolutionSlugs, 'solution', $solutions);
    $buildTokens($filterProductionSlugs, 'production', $productions);
    $buildTokens($filterHashSlugs, 'hash', $hashes, '#');
    $buildTokens($filterYearSlugs, 'year', $years);
    $buildTokens($genericSlugs, 'filter', array_merge($industries, $spaces, $clients, $solutions, $productions, $hashes, $years));

    if (!empty($filterSearch)) {
        $q = $currentQuery; unset($q['search']); unset($q['q']);
        $activeTokens[] = [
            'param'     => 'search',
            'slug'      => $filterSearch,
            'label'     => Str::ucfirst($filterSearch),
            'removeUrl' => $baseUrl . (!empty($q) ? '?' . http_build_query($q) : '')
        ];
    }

    $pageNum = max(1, (int)get('page', 1));

    return [
        'industries'       => $industries, 
        'spaces'           => $spaces, 
        'clients'          => $clients,
        'solutions'        => $solutions,
        'productions'      => $productions,
        'hashes'           => $hashes,
        'years'            => $years,
        'quickFilters'     => $configuredQuick,
        'filterIndustry'   => !empty($filterIndustrySlugs) ? implode(',', $filterIndustrySlugs) : null,
        'filterSpace'      => !empty($filterSpaceSlugs) ? implode(',', $filterSpaceSlugs) : null,
        'filterClient'     => !empty($filterClientSlugs) ? implode(',', $filterClientSlugs) : null,
        'filterSolution'   => !empty($filterSolutionSlugs) ? implode(',', $filterSolutionSlugs) : null,
        'filterProduction' => !empty($filterProductionSlugs) ? implode(',', $filterProductionSlugs) : null,
        'filterHash'       => !empty($filterHashSlugs) ? implode(',', $filterHashSlugs) : null,
        'filterYear'       => !empty($filterYearSlugs) ? implode(',', $filterYearSlugs) : null,
        'filterGeneric'    => !empty($genericSlugs) ? implode(',', $genericSlugs) : null,
        'filterSearch'     => $filterSearch,
        'isFiltered'       => $isFiltered,
        'activeTokens'     => $activeTokens,
        'projects'         => $projects->paginate(['limit' => 12, 'page' => $isFiltered ? 1 : $pageNum, 'method' => 'query']),
        'images'           => $isFiltered ? ($filteredImages ? $filteredImages->paginate(['limit' => 24, 'page' => $pageNum, 'method' => 'query']) : null) : null,
    ];
};
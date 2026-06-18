<?php
/**
 * Transfer Card Helper - ENTERPRISE EDITION v2.0
 * Complete redesign for million-dollar platform aesthetics
 * Features: Enhanced visual hierarchy, multi-phase display, social proof, engagement metrics
 */
class TransferCardHelper {
    
    /**
     * Get the JavaScript function for rendering enterprise-grade transfer cards
     * @param string $layout 'single' for dashboard (full width), 'grid' for browse (2-col)
     */
    public static function getTransferCardJS($theme, $isPremium, $maleAvatarUrl, $femaleAvatarUrl, $basePath, $layout = 'grid') {
        $isPremiumJS = $isPremium ? 'true' : 'false';
        $isGridLayout = $layout === 'grid';
        
        return <<<JS
function renderTransferCard(t, index) {
    var avatar = t.user_avatar || t.avatar_url || '';
    
    if (!avatar || avatar === 'null' || avatar === '') {
        var gender = (t.gender || t.user_gender || 'male').toLowerCase();
        avatar = gender === 'female' ? '{$femaleAvatarUrl}' : '{$maleAvatarUrl}';
    } else if (!avatar.startsWith('http') && !avatar.includes('serve-image.php')) {
        if (avatar.startsWith('/')) {
            avatar = '/serve-image.php?path=' + encodeURIComponent(avatar);
        } else {
            avatar = '/serve-image.php?path=' + encodeURIComponent('/' + avatar);
        }
    } else if (avatar.includes('serve-image.php') && !avatar.startsWith('/')) {
        avatar = '/' + avatar;
    }
    
    var fullName = t.user_name || t.name || 'Unknown';
    var firstName = fullName.split(' ')[0];
    var lastName = fullName.split(' ').slice(1).join(' ');
    var lastInitial = lastName ? lastName.charAt(0).toUpperCase() + '.' : '';
    var displayName = (firstName + ' ' + lastInitial).trim();
    
    var role = (t.user_role || t.role || 'Teacher');
    var roleKey = role.toLowerCase();
    var plan = (t.subscription_plan || t.plan || 'free').toLowerCase();
    
    // Role-based styling
    var roleConfig = {
        'teacher': { 
            bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200',
            darkBg: 'bg-blue-900/40', darkText: 'text-blue-300', darkBorder: 'border-blue-700/50',
            accent: 'from-blue-500 to-indigo-600', icon: 'book-open'
        },
        'hod': { 
            bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200',
            darkBg: 'bg-purple-900/40', darkText: 'text-purple-300', darkBorder: 'border-purple-700/50',
            accent: 'from-purple-500 to-pink-600', icon: 'briefcase'
        },
        'principal': { 
            bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200',
            darkBg: 'bg-emerald-900/40', darkText: 'text-emerald-300', darkBorder: 'border-emerald-700/50',
            accent: 'from-emerald-500 to-teal-600', icon: 'award'
        },
        'secretary': { 
            bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200',
            darkBg: 'bg-rose-900/40', darkText: 'text-rose-300', darkBorder: 'border-rose-700/50',
            accent: 'from-rose-500 to-red-600', icon: 'file-text'
        }
    };
    var rc = roleConfig[roleKey] || roleConfig['teacher'];
    var isPremiumTheme = {$isPremiumJS};
    
    // Urgency styling
    var urgencyConfig = {
        'urgent': { 
            bg: isPremiumTheme ? 'bg-red-900/50' : 'bg-red-100', 
            text: isPremiumTheme ? 'text-red-300' : 'text-red-700', 
            icon: 'zap',
            label: 'Urgent'
        },
        'normal': { 
            bg: isPremiumTheme ? 'bg-slate-700/50' : 'bg-slate-100', 
            text: isPremiumTheme ? 'text-slate-300' : 'text-slate-600', 
            icon: 'clock',
            label: 'Normal'
        },
        'flexible': { 
            bg: isPremiumTheme ? 'bg-green-900/50' : 'bg-green-100', 
            text: isPremiumTheme ? 'text-green-300' : 'text-green-700', 
            icon: 'calendar',
            label: 'Flexible'
        }
    };
    var urgency = (t.urgency || 'normal').toLowerCase();
    var us = urgencyConfig[urgency] || urgencyConfig['normal'];
    
    // Transfer type styling
    var transferTypeConfig = {
        'mutual': { 
            bg: isPremiumTheme ? 'bg-indigo-900/50' : 'bg-indigo-100', 
            text: isPremiumTheme ? 'text-indigo-300' : 'text-indigo-700', 
            label: 'Mutual Exchange',
            icon: 'repeat'
        },
        'mutual_exchange': { 
            bg: isPremiumTheme ? 'bg-indigo-900/50' : 'bg-indigo-100', 
            text: isPremiumTheme ? 'text-indigo-300' : 'text-indigo-700', 
            label: 'Mutual Exchange',
            icon: 'repeat'
        },
        'one_way': { 
            bg: isPremiumTheme ? 'bg-amber-900/50' : 'bg-amber-100', 
            text: isPremiumTheme ? 'text-amber-300' : 'text-amber-700', 
            label: 'One-way',
            icon: 'arrow-right'
        },
        'one-way': { 
            bg: isPremiumTheme ? 'bg-amber-900/50' : 'bg-amber-100', 
            text: isPremiumTheme ? 'text-amber-300' : 'text-amber-700', 
            label: 'One-way',
            icon: 'arrow-right'
        },
        'either': { 
            bg: isPremiumTheme ? 'bg-slate-700/50' : 'bg-slate-100', 
            text: isPremiumTheme ? 'text-slate-300' : 'text-slate-600', 
            label: 'Either',
            icon: 'shuffle'
        }
    };
    var transferType = (t.transfer_type || 'either').toLowerCase().replace(' ', '_');
    var ts = transferTypeConfig[transferType] || transferTypeConfig['either'];
    
    var planBadge = '';
    if (plan === 'premium' || plan === 'ultimate') {
        planBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gradient-to-r from-amber-400 via-amber-500 to-orange-500 text-white text-xs font-bold rounded-full shadow-md"><i data-lucide="crown" class="w-3.5 h-3.5 fill-current"></i>PREMIUM</span>';
    } else if (plan === 'standard') {
        planBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gradient-to-r from-blue-500 to-indigo-600 text-white text-xs font-bold rounded-full shadow-md">STANDARD</span>';
    }
    
    var featuredBadge = t.is_featured ? 
        '<div class="absolute -top-1 -left-1 right-0 z-10">' +
            '<div class="bg-gradient-to-r from-amber-400 via-orange-500 to-amber-400 text-white text-xs font-extrabold px-4 py-2 rounded-br-2xl rounded-tl-xl shadow-xl flex items-center gap-2 animate-shimmer" style="background-size: 200% 100%;">' +
                '<i data-lucide="zap" class="w-4 h-4 fill-current"></i> FEATURED' +
            '</div>' +
        '</div>' : '';
    
    // Academic info - only for teachers, HODs, and principals
    var showAcademics = ['teacher', 'hod', 'principal'].indexOf(roleKey) !== -1;
    
    // Parse subjects
    var subjectsDisplay = 'Not specified';
    if (t.subjects) {
        try {
            var parsed = typeof t.subjects === 'string' ? JSON.parse(t.subjects) : t.subjects;
            subjectsDisplay = Array.isArray(parsed) ? parsed.join(', ') : t.subjects;
        } catch (e) {
            subjectsDisplay = t.subjects;
        }
    }
    
    // Parse grades
    var gradesDisplay = 'Not specified';
    if (t.grades) {
        try {
            var parsed = typeof t.grades === 'string' ? JSON.parse(t.grades) : t.grades;
            gradesDisplay = Array.isArray(parsed) ? parsed.join(', ') : t.grades;
        } catch (e) {
            gradesDisplay = t.grades;
        }
    }
    
    // Reason for transfer - shorter truncation
    var reason = t.reason || t.notes || t.transfer_reason || '';
    var reasonDisplay = reason ? (reason.length > 80 ? reason.substring(0, 80) + '...' : reason) : '';
    
    // Social proof metrics
    var viewCount = t.view_count || 0;
    var interestCount = t.interest_count || 0;
    var demandLevel = t.demand_level || 'low'; // from v_transfers_with_engagement view
    
    var demandBadge = '';
    if (demandLevel === 'high') {
        demandBadge = '<span class="inline-flex items-center gap-1 px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-md animate-pulse"><i data-lucide="flame" class="w-3 h-3 fill-current"></i> High Demand</span>';
    } else if (demandLevel === 'medium') {
        demandBadge = '<span class="inline-flex items-center gap-1 px-2 py-1 bg-orange-100 text-orange-700 text-xs font-semibold rounded-md"><i data-lucide="trending-up" class="w-3 h-3"></i> Trending</span>';
    }
    
    var timeAgo = '';
    if (t.created_at) {
        var created = new Date(t.created_at);
        var now = new Date();
        var diffMs = now - created;
        var diffMins = Math.floor(diffMs / (1000 * 60));
        var diffHours = Math.floor(diffMs / (1000 * 60 * 60));
        var diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
        
        if (diffMins < 5) timeAgo = 'Just now';
        else if (diffMins < 60) timeAgo = diffMins + 'm ago';
        else if (diffHours < 24) timeAgo = diffHours + 'h ago';
        else if (diffDays === 1) timeAgo = 'Yesterday';
        else if (diffDays < 7) timeAgo = diffDays + 'd ago';
        else if (diffDays < 30) timeAgo = Math.floor(diffDays / 7) + 'w ago';
        else timeAgo = Math.floor(diffDays / 30) + 'mo ago';
    }
    
    // Theme-based styling
    var cardBg = isPremiumTheme ? 'bg-slate-800/95 border-slate-700 hover:border-slate-600' : 'bg-white border-slate-200 hover:border-slate-300';
    var textPrimary = isPremiumTheme ? 'text-white' : 'text-slate-900';
    var textSecondary = isPremiumTheme ? 'text-slate-400' : 'text-slate-500';
    var textMuted = isPremiumTheme ? 'text-slate-500' : 'text-slate-400';
    
    var currentBoxBg = isPremiumTheme ? 'bg-gradient-to-br from-red-950/80 to-rose-950/60 border-red-900/60' : 'bg-gradient-to-br from-red-50 to-rose-50 border-red-200';
    var desiredBoxBg = isPremiumTheme ? 'bg-gradient-to-br from-emerald-950/80 to-green-950/60 border-emerald-900/60' : 'bg-gradient-to-br from-emerald-50 to-green-50 border-emerald-200';
    var infoBg = isPremiumTheme ? 'bg-slate-700/50' : 'bg-slate-50';
    
    var featuredRing = t.is_featured ? 'ring-2 ring-amber-400 ring-offset-2 ' + (isPremiumTheme ? 'ring-offset-slate-900' : 'ring-offset-white') : '';
    var userId = t.user_id || t.id;
    
    var phaseBadge = '';
    var phaseMatchBadge = '';
    
    if (t.candidate_teaching_phase || t.teaching_phase) {
        var mainPhase = t.candidate_teaching_phase || t.teaching_phase || 'Not specified';
        var phaseDisplay = mainPhase.replace(/-/g, ' ').toUpperCase();
        
        // Phase-specific colors and icons
        var phaseConfig = {
            'junior-primary': { color: 'from-pink-500 to-rose-600', icon: 'baby', bg: 'bg-pink-100', text: 'text-pink-700', border: 'border-pink-300' },
            'upper-primary': { color: 'from-blue-500 to-cyan-600', icon: 'book-open', bg: 'bg-blue-100', text: 'text-blue-700', border: 'border-blue-300' },
            'junior-secondary': { color: 'from-green-500 to-emerald-600', icon: 'school', bg: 'bg-green-100', text: 'text-green-700', border: 'border-green-300' },
            'senior-secondary': { color: 'from-orange-500 to-red-600', icon: 'award', bg: 'bg-orange-100', text: 'text-orange-700', border: 'border-orange-300' }
        };
        
        var config = phaseConfig[mainPhase] || { color: 'from-slate-500 to-slate-600', icon: 'graduation-cap', bg: 'bg-slate-100', text: 'text-slate-700', border: 'border-slate-300' };
        
        phaseBadge = '<div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-gradient-to-r ' + config.color + ' text-white rounded-lg text-xs font-bold shadow-sm"><i data-lucide="' + config.icon + '" class="w-3.5 h-3.5"></i><span>' + phaseDisplay + '</span></div>';
    }
    
    if (t.phase_match == 1) {
        phaseMatchBadge = '<div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-green-500/20 text-green-600 border-2 border-green-500/30 rounded-lg text-xs font-bold animate-pulse"><i data-lucide="zap" class="w-3.5 h-3.5 fill-current"></i><span>SAME PHASE</span></div>';
    }
    
    var additionalPhases = '';
    if (t.teaching_phases) {
        try {
            var phases = typeof t.teaching_phases === 'string' ? JSON.parse(t.teaching_phases) : t.teaching_phases;
            var phaseKeys = Object.keys(phases);
            if (phaseKeys.length > 1) {
                additionalPhases = '<div class="mt-2 flex flex-wrap gap-1.5"><span class="text-xs text-slate-600 font-medium">Also teaches:</span>';
                phaseKeys.forEach(function(phaseKey) {
                    if (phaseKey !== (t.candidate_teaching_phase || t.teaching_phase)) {
                        var phaseDisplay = phaseKey.replace(/-/g, ' ').toUpperCase();
                        additionalPhases += '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-xs font-semibold"><i data-lucide="plus-circle" class="w-3 h-3"></i>' + phaseDisplay + '</span>';
                    }
                });
                additionalPhases += '</div>';
            }
        } catch (e) {
            console.log('[v0] Error parsing teaching_phases:', e);
        }
    }
    
    var phaseBadgesHTML = '';
    var phaseDetailsHTML = '';
    
    if (t.calculated_phases && t.calculated_phases.length > 0 && t.phase_grades && t.phase_subjects) {
        var phaseColors = {
            'Junior Primary': { bg: 'bg-yellow-100', text: 'text-yellow-800', border: 'border-yellow-300', icon: '📒', darkBg: 'bg-yellow-900/30', darkText: 'text-yellow-300', darkBorder: 'border-yellow-700' },
            'Upper Primary': { bg: 'bg-blue-100', text: 'text-blue-800', border: 'border-blue-300', icon: '📘', darkBg: 'bg-blue-900/30', darkText: 'text-blue-300', darkBorder: 'border-blue-700' },
            'Junior Secondary': { bg: 'bg-green-100', text: 'text-green-800', border: 'border-green-300', icon: '📗', darkBg: 'bg-green-900/30', darkText: 'text-green-300', darkBorder: 'border-green-700' },
            'Senior Secondary': { bg: 'bg-purple-100', text: 'text-purple-800', border: 'border-purple-300', icon: '📕', darkBg: 'bg-purple-900/30', darkText: 'text-purple-300', darkBorder: 'border-purple-700' }
        };
        
        phaseDetailsHTML = '<div class="mb-4"><div class="flex items-center gap-2 mb-3"><i data-lucide="graduation-cap" class="w-4 h-4 ' + (isPremiumTheme ? 'text-slate-400' : 'text-slate-600') + '"></i><span class="text-xs font-bold uppercase tracking-wider ' + (isPremiumTheme ? 'text-slate-400' : 'text-slate-600') + '">Teaching Profile</span></div><div class="space-y-2">';
        
        var primaryPhaseFound = false;
        for (var i = 0; i < t.calculated_phases.length; i++) {
            var phase = t.calculated_phases[i];
            var grades = t.phase_grades[phase] || [];
            var subjects = t.phase_subjects[phase] || [];
            var colors = phaseColors[phase] || phaseColors['Senior Secondary'];
            var isPrimaryPhase = (i === 0 && !primaryPhaseFound); // First phase is primary
            
            if (subjects.length > 0) {
                var phaseCardBg = isPremiumTheme ? colors.darkBg : colors.bg;
                var phaseCardText = isPremiumTheme ? colors.darkText : colors.text;
                var phaseCardBorder = isPremiumTheme ? colors.darkBorder : colors.border;
                
                phaseDetailsHTML += '<div class="flex items-start gap-2 p-3 rounded-lg border-2 ' + phaseCardBorder + ' ' + phaseCardBg + '"><span class="text-lg shrink-0">' + colors.icon + '</span><div class="flex-1 min-w-0"><div class="flex items-center gap-2 mb-1"><span class="font-bold text-sm ' + phaseCardText + '">' + phase + '</span>' + (isPrimaryPhase ? '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-gradient-to-r from-amber-400 to-orange-500 text-white text-[10px] font-extrabold rounded-full"><i data-lucide="star" class="w-2.5 h-2.5 fill-current"></i>PRIMARY</span>' : '') + '</div><p class="text-xs ' + (isPremiumTheme ? 'text-slate-300' : 'text-slate-700') + ' font-medium mb-1">' + subjects.join(', ') + '</p><p class="text-[10px] ' + (isPremiumTheme ? 'text-slate-500' : 'text-slate-500') + ' font-semibold uppercase tracking-wide">Grades ' + grades.join(', ') + '</p></div></div>';
                
                if (isPrimaryPhase) primaryPhaseFound = true;
            }
        }
        phaseDetailsHTML += '</div></div>';
    } else {
        // Fallback to old display if no phase mapping
        phaseDetailsHTML = (showAcademics && (t.subjects || t.grades)) ? '<div class="' + infoBg + ' rounded-lg p-3 mb-3 border ' + (isPremiumTheme ? 'border-slate-700' : 'border-slate-200') + '"><div class="grid grid-cols-2 gap-3"><div><p class="text-[10px] font-bold ' + textMuted + ' uppercase tracking-wide mb-1">Subjects</p><p class="text-xs font-semibold ' + textPrimary + ' line-clamp-2" title="' + subjectsDisplay + '">' + subjectsDisplay + '</p></div><div><p class="text-[10px] font-bold ' + textMuted + ' uppercase tracking-wide mb-1">Grades</p><p class="text-xs font-semibold ' + textPrimary + '">' + gradesDisplay + '</p></div></div></div>' : '';
    }
    
    // cardBg, textPrimary, textSecondary, textMuted, currentBoxBg, desiredBoxBg, infoBg are already defined above
    
    var featuredRing = t.is_featured ? 'ring-2 ring-amber-400 ring-offset-2 ' + (isPremiumTheme ? 'ring-offset-slate-900' : 'ring-offset-white') : '';
    var userId = t.user_id || t.id;
    
    var credentialsHTML = '';
    if (t.years_experience || t.highest_qualification) {
        credentialsHTML = '<div class="flex items-center gap-3 mb-3 text-xs">';
        if (t.years_experience && t.years_experience > 0) {
            credentialsHTML += '<span class="inline-flex items-center gap-1 ' + (isPremiumTheme ? 'text-slate-300' : 'text-slate-700') + ' font-semibold"><i data-lucide="briefcase" class="w-3.5 h-3.5"></i>' + t.years_experience + ' years exp</span>';
        }
        if (t.highest_qualification) {
            credentialsHTML += '<span class="inline-flex items-center gap-1 ' + (isPremiumTheme ? 'text-slate-300' : 'text-slate-700') + ' font-semibold"><i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>' + t.highest_qualification + '</span>';
        }
        credentialsHTML += '</div>';
    }
    
    var socialProofHTML = '';
    if (viewCount > 0 || interestCount > 0 || demandBadge) {
        socialProofHTML = '<div class="flex items-center gap-2 flex-wrap pt-3 border-t ' + (isPremiumTheme ? 'border-slate-700' : 'border-slate-100') + ' text-xs">';
        
        if (viewCount > 0) {
            socialProofHTML += '<span class="inline-flex items-center gap-1 ' + (isPremiumTheme ? 'text-slate-400' : 'text-slate-500') + '"><i data-lucide="eye" class="w-3 h-3"></i>' + viewCount + ' views</span>';
        }
        
        if (interestCount > 0) {
            socialProofHTML += '<span class="inline-flex items-center gap-1 text-green-600 font-semibold"><i data-lucide="users" class="w-3 h-3"></i>' + interestCount + ' interested</span>';
        }
        
        if (demandBadge) {
            socialProofHTML += demandBadge;
        }
        
        socialProofHTML += '</div>';
    }
    
    return '<div class="transfer-card ' + cardBg + ' rounded-2xl border-2 shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 group relative ' + featuredRing + ' transform hover:-translate-y-1" data-id="' + t.id + '" data-user-id="' + userId + '" style="animation-delay: ' + (index * 0.05) + 's;">' +
        featuredBadge +
        
        '<div class="h-1.5 bg-gradient-to-r ' + rc.accent + '"></div>' +
        
        '<div class="p-5">' +
            // Header with avatar and name
            '<div class="flex items-start gap-4 mb-4">' +
                '<a href="{$basePath}/dashboard/request-detail?id=' + t.id + '" class="relative flex-shrink-0 group/avatar">' +
                    '<img src="' + avatar + '" alt="' + displayName + '" ' +
                         'class="w-20 h-20 rounded-2xl object-cover ring-2 ' + (isPremiumTheme ? 'ring-slate-600' : 'ring-slate-100') + ' shadow-md group-hover/avatar:ring-amber-400 transition-all"' +
                         ' onerror="this.src=\'{$maleAvatarUrl}\'">' +
                    (plan !== 'free' ? 
                        '<div class="absolute -bottom-2 -right-2 w-7 h-7 bg-gradient-to-br from-amber-400 to-orange-500 rounded-xl flex items-center justify-center shadow-lg ring-2 ring-white">' +
                            '<i data-lucide="crown" class="w-3.5 h-3.5 text-white fill-current"></i>' +
                        '</div>' : '') +
                '</a>' +
                '<div class="flex-1 min-w-0">' +
                    '<div class="flex items-center gap-2 flex-wrap mb-2">' +
                        '<a href="{$basePath}/dashboard/request-detail?id=' + t.id + '" class="font-extrabold text-lg ' + textPrimary + ' truncate hover:underline">' + displayName + '</a>' +
                        planBadge +
                    '</div>' +
                    '<div class="flex items-center gap-2 flex-wrap mb-2">' +
                        '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 ' + (isPremiumTheme ? rc.darkBg + ' ' + rc.darkText + ' ' + rc.darkBorder : rc.bg + ' ' + rc.text + ' ' + rc.border) + ' text-xs font-bold rounded-lg border uppercase tracking-wide"><i data-lucide="' + rc.icon + '" class="w-3.5 h-3.5"></i>' + role + '</span>' +
                        (timeAgo ? '<span class="text-xs ' + textMuted + ' flex items-center gap-1 font-medium"><i data-lucide="clock" class="w-3 h-3"></i>' + timeAgo + '</span>' : '') +
                    '</div>' +
                    '<div class="flex items-center gap-2 flex-wrap text-xs ' + textSecondary + '">' +
                        '<span class="inline-flex items-center gap-1"><i data-lucide="star" class="w-3 h-3 fill-current text-amber-500"></i>98% Profile</span>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            
            // Teaching Profile (multi-phase)
            phaseDetailsHTML +
            
            // Credentials
            credentialsHTML +
            
            '<div class="grid grid-cols-2 gap-3 mb-4">' +
                // Current Location Box
                '<div class="' + currentBoxBg + ' border-2 rounded-xl p-3 relative overflow-hidden">' +
                    // Decorative background element
                    '<div class="absolute top-0 right-0 w-16 h-16 bg-red-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>' +
                    '<div class="relative">' +
                        '<div class="flex items-center gap-2 mb-3">' +
                            '<div class="w-8 h-8 bg-gradient-to-br from-red-500 to-rose-600 rounded-xl flex items-center justify-center shadow-md ring-2 ring-red-200/50"><i data-lucide="map-pin" class="w-4 h-4 text-white"></i></div>' +
                            '<span class="text-xs font-extrabold ' + (isPremiumTheme ? 'text-red-400' : 'text-red-700') + ' uppercase tracking-wider">Current</span>' +
                        '</div>' +
                        '<div class="space-y-2">' +
                            // School with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-red-900/50' : 'bg-red-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="school" class="w-3 h-3 ' + (isPremiumTheme ? 'text-red-400' : 'text-red-600') + '"></i></div>' +
                                '<p class="text-xs font-bold ' + textPrimary + ' leading-tight line-clamp-1" title="' + (t.current_school || 'Not specified') + '">' + (t.current_school || 'Not specified') + '</p>' +
                            '</div>' +
                            // Circuit with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-red-900/50' : 'bg-red-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="git-branch" class="w-3 h-3 ' + (isPremiumTheme ? 'text-red-400' : 'text-red-600') + '"></i></div>' +
                                '<p class="text-xs ' + textSecondary + ' truncate font-medium">' + (t.current_circuit || 'Not specified') + '</p>' +
                            '</div>' +
                            // Region with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-red-900/50' : 'bg-red-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="map" class="w-3 h-3 ' + (isPremiumTheme ? 'text-red-400' : 'text-red-600') + '"></i></div>' +
                                '<p class="text-xs ' + textMuted + ' truncate">' + (t.current_region || 'Not specified') + '</p>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                // Transfer Direction Arrow (center visual connector)
                // Seeking Location Box
                '<div class="' + desiredBoxBg + ' border-2 rounded-xl p-3 relative overflow-hidden">' +
                    // Decorative background element
                    '<div class="absolute top-0 right-0 w-16 h-16 bg-emerald-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>' +
                    '<div class="relative">' +
                        '<div class="flex items-center gap-2 mb-3">' +
                            '<div class="w-8 h-8 bg-gradient-to-br from-emerald-500 to-green-600 rounded-xl flex items-center justify-center shadow-md ring-2 ring-emerald-200/50"><i data-lucide="compass" class="w-4 h-4 text-white"></i></div>' +
                            '<span class="text-xs font-extrabold ' + (isPremiumTheme ? 'text-emerald-400' : 'text-emerald-700') + ' uppercase tracking-wider">Seeking</span>' +
                        '</div>' +
                        '<div class="space-y-2">' +
                            // School with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-emerald-900/50' : 'bg-emerald-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="school" class="w-3 h-3 ' + (isPremiumTheme ? 'text-emerald-400' : 'text-emerald-600') + '"></i></div>' +
                                '<p class="text-xs font-bold ' + textPrimary + ' leading-tight line-clamp-1" title="' + (t.desired_school || 'Open to options') + '">' + (t.desired_school || 'Open to options') + '</p>' +
                            '</div>' +
                            // Circuit with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-emerald-900/50' : 'bg-emerald-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="git-branch" class="w-3 h-3 ' + (isPremiumTheme ? 'text-emerald-400' : 'text-emerald-600') + '"></i></div>' +
                                '<p class="text-xs ' + textSecondary + ' truncate font-medium">' + (t.desired_circuit || 'Any Circuit') + '</p>' +
                            '</div>' +
                            // Region with icon
                            '<div class="flex items-start gap-2">' +
                                '<div class="w-5 h-5 ' + (isPremiumTheme ? 'bg-emerald-900/50' : 'bg-emerald-100') + ' rounded-md flex items-center justify-center shrink-0 mt-0.5"><i data-lucide="map" class="w-3 h-3 ' + (isPremiumTheme ? 'text-emerald-400' : 'text-emerald-600') + '"></i></div>' +
                                '<p class="text-xs ' + textMuted + ' truncate">' + (t.desired_region || 'Open') + '</p>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            // End of enhanced location boxes
            
            // Transfer type and urgency badges
            '<div class="flex items-center gap-2 flex-wrap mb-4">' +
                '<span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 ' + us.bg + ' ' + us.text + ' text-xs font-bold rounded-lg"><i data-lucide="' + us.icon + '" class="w-3.5 h-3.5"></i> ' + us.label + '</span>' +
                '<span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 ' + ts.bg + ' ' + ts.text + ' text-xs font-bold rounded-lg"><i data-lucide="' + ts.icon + '" class="w-3.5 h-3.5"></i> ' + ts.label + '</span>' +
            '</div>' +
            
            // Reason quote
            (reasonDisplay ? '<div class="' + infoBg + ' rounded-xl p-4 mb-4 border-l-4 ' + (isPremiumTheme ? 'border-amber-500' : 'border-blue-500') + '"><p class="text-sm ' + textSecondary + ' leading-relaxed italic line-clamp-2">"' + reasonDisplay + '"</p></div>' : '') +
            
            // CTA buttons
            '<div class="flex gap-3 mb-3">' +
                '<a href="{$basePath}/dashboard/request-detail?id=' + t.id + '" class="flex-1 py-3.5 px-4 ' + (isPremiumTheme ? 'bg-gradient-to-r from-amber-500 via-amber-600 to-orange-500 hover:from-amber-400 hover:via-amber-500 hover:to-orange-400 shadow-lg shadow-amber-500/30' : 'bg-gradient-to-r from-slate-900 to-slate-800 hover:from-slate-800 hover:to-slate-700') + ' text-white rounded-xl text-center font-extrabold text-sm transition-all transform hover:scale-[1.02] active:scale-[0.98] shadow-md"><span class="inline-flex items-center gap-2"><i data-lucide="user-check" class="w-4 h-4"></i>View Full Match Profile<i data-lucide="arrow-right" class="w-4 h-4"></i></span></a>' +
                '<button onclick="openCardMessageModal(' + userId + ', \\'' + displayName.replace(/'/g, "\\'") + '\\', ' + t.id + ')" class="px-5 py-3.5 ' + (isPremiumTheme ? 'bg-slate-700 hover:bg-slate-600 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700') + ' rounded-xl font-extrabold transition-all flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98] shadow-md" title="Send Message"><i data-lucide="message-circle" class="w-5 h-5"></i><span class="hidden sm:inline">Message</span></button>' +
            '</div>' +
            
            // Social proof footer
            socialProofHTML +
        '</div>' +
    '</div>';
}
JS;
    }
    
    /**
     * Get the message modal HTML
     */
    public static function getMessageModalHTML($theme, $isPremium) {
        $modalBg = $isPremium ? 'bg-slate-800' : 'bg-white';
        $inputBg = $isPremium ? 'bg-slate-700 border-slate-600 text-white placeholder-slate-400' : 'bg-slate-100 border-slate-200 text-slate-900 placeholder-slate-500';
        $buttonPrimary = $isPremium ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 shadow shadow-amber-500/25' : 'bg-slate-900 hover:bg-slate-800 text-white';
        $buttonSecondary = $isPremium ? 'bg-slate-700 hover:bg-slate-600 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700';
        $textPrimary = $isPremium ? 'text-white' : 'text-slate-900';
        $textMuted = $isPremium ? 'text-slate-400' : 'text-slate-500';
        
        return <<<HTML
<!-- Card Message Modal -->
<div id="cardMessageModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="{$modalBg} rounded-t-3xl sm:rounded-2xl shadow-2xl w-full sm:max-w-md p-6 pb-8 sm:pb-6 max-h-[85vh] overflow-y-auto transform transition-transform duration-300">
        <div class="w-12 h-1.5 bg-gray-300 rounded-full mx-auto mb-4 sm:hidden"></div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-xl font-bold {$textPrimary}">Send Message</h3>
                <p class="{$textMuted} text-sm" id="cardMessageRecipientName">to User</p>
            </div>
            <button onclick="closeCardMessageModal()" class="p-2 {$buttonSecondary} rounded-full transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="cardMessageForm" onsubmit="sendCardMessage(event)">
            <input type="hidden" id="cardMessageRecipientId">
            <input type="hidden" id="cardMessageRequestId">
            <textarea id="cardMessageContent" rows="4" class="w-full {$inputBg} border-2 rounded-xl p-4 resize-none focus:ring-2 focus:ring-amber-500 focus:border-transparent outline-none text-base transition-all" placeholder="Hi! I saw your transfer request and would like to connect..."></textarea>
            <div class="flex gap-3 mt-4">
                <button type="button" onclick="closeCardMessageModal()" class="flex-1 py-3.5 {$buttonSecondary} rounded-xl font-bold transition text-base active:scale-95">Cancel</button>
                <button type="submit" id="cardMessageSubmitBtn" class="flex-1 py-3.5 {$buttonPrimary} rounded-xl font-bold text-base transition active:scale-95 flex items-center justify-center gap-2"><span>Send Message</span><i data-lucide="send" class="w-4 h-4"></i></button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-3 pointer-events-none"></div>
HTML;
    }
    
    /**
     * Get the message modal JavaScript with MESSAGE LIMIT ENFORCEMENT
     */
    public static function getMessageModalJS($basePath) {
        return <<<JS
window.openCardMessageModal = function(recipientId, recipientName, requestId) {
    document.getElementById('cardMessageRecipientId').value = recipientId;
    document.getElementById('cardMessageRecipientName').textContent = 'to ' + recipientName;
    document.getElementById('cardMessageRequestId').value = requestId || '';
    document.getElementById('cardMessageContent').value = '';
    document.getElementById('cardMessageModal').classList.remove('hidden');
    document.getElementById('cardMessageModal').classList.add('flex');
    document.body.style.overflow = 'hidden';
    
    setTimeout(function() {
        document.getElementById('cardMessageContent').focus();
    }, 100);
};

window.closeCardMessageModal = function() {
    document.getElementById('cardMessageModal').classList.add('hidden');
    document.getElementById('cardMessageModal').classList.remove('flex');
    document.body.style.overflow = '';
};

window.sendCardMessage = async function(e) {
    e.preventDefault();
    
    const recipientId = document.getElementById('cardMessageRecipientId').value;
    const content = document.getElementById('cardMessageContent').value.trim();
    const btn = document.getElementById('cardMessageSubmitBtn');
    const originalText = btn.innerHTML;
    
    if (!content) {
        showToast('Please enter a message', 'error');
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<div class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin mx-auto"></div>';
    
    try {
        const res = await fetch('{$basePath}/api/messages/send.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                receiver_id: recipientId,
                content: content
            })
        });
        
        const data = await res.json();
        
        if (data.success) {
            showToast('Message sent successfully!', 'success');
            closeCardMessageModal();
            
            // Show usage warning if limit is approaching
            if (data.messages_remaining !== undefined && data.messages_remaining !== -1 && data.messages_remaining <= 2) {
                setTimeout(function() {
                    const upgradeMsg = data.messages_remaining === 0 
                        ? 'You\\'ve reached your daily message limit. Upgrade to Standard (N\$100/month) for unlimited messaging.'
                        : 'You have ' + data.messages_remaining + ' message' + (data.messages_remaining === 1 ? '' : 's') + ' remaining today. Upgrade for unlimited messaging.';
                    showToast(upgradeMsg, 'warning', 8000);
                }, 1500);
            }
        } else if (data.limit_reached) {
            // Specific handling for message limit reached
            showToast(data.message, 'error', 10000);
            closeCardMessageModal();
            
            // Show upgrade modal
            setTimeout(function() {
                if (confirm(data.message + '\\n\\nWould you like to view upgrade options?')) {
                    window.location.href = data.upgrade_url || '{$basePath}/dashboard/subscription';
                }
            }, 500);
        } else {
            showToast(data.message || 'Failed to send message', 'error');
        }
    } catch (error) {
        console.error('Send message error:', error);
        showToast('Network error. Please try again.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
};

// Enhanced toast with longer duration for warnings
function showToast(message, type = 'info', duration = 5000) {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-orange-500',
        info: 'bg-blue-500'
    };
    
    const icons = {
        success: 'check-circle',
        error: 'x-circle',
        warning: 'alert-triangle',
        info: 'info'
    };
    
    const toast = document.createElement('div');
    toast.className = 'fixed bottom-24 right-4 ' + colors[type] + ' text-white px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center gap-3 max-w-md animate-slideUp';
    toast.innerHTML = '<i data-lucide="' + icons[type] + '" class="w-5 h-5"></i><span class="font-medium">' + message + '</span>';
    
    document.body.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(20px)';
        setTimeout(function() { toast.remove(); }, 300);
    }, duration);
}

// Close modal on outside click
document.addEventListener('click', function(e) {
    const modal = document.getElementById('cardMessageModal');
    if (e.target === modal) {
        closeCardMessageModal();
    }
});

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('cardMessageModal');
        if (modal && !modal.classList.contains('hidden')) {
            closeCardMessageModal();
        }
    }
});
JS;
    }
    
    /**
     * Get advertisement card JS - IMPROVED: Full-width responsive images
     */
    public static function getAdvertCardJS($isPremium, $basePath) {
        $isPremiumJS = $isPremium ? 'true' : 'false';
        
        return <<<JS
function renderAdvertisementCard(ad) {
    if (!ad) return '';
    
    var isPremiumTheme = {$isPremiumJS};
    var cardBg = isPremiumTheme ? 'bg-slate-800/95 border-slate-700' : 'bg-white border-slate-200';
    var textPrimary = isPremiumTheme ? 'text-white' : 'text-slate-900';
    var textSecondary = isPremiumTheme ? 'text-slate-300' : 'text-slate-600';
    var sponsoredBg = isPremiumTheme ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : 'bg-amber-50 text-amber-700 border-amber-200';
    var buttonBg = isPremiumTheme ? 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 shadow-lg shadow-amber-500/30' : 'bg-slate-900 hover:bg-slate-800 text-white shadow-md';
    
    var imageUrl = ad.image_url || '';
    var title = ad.title || 'Advertisement';
    var description = ad.description || '';
    var targetUrl = ad.target_url || '#';
    var companyName = ad.company_name || 'Sponsor';
    
    var adId = ad.id || Math.random();
    
    return '<div class="advertisement-card ' + cardBg + ' rounded-2xl border-2 shadow-lg overflow-hidden mb-6 transition-all duration-300 hover:shadow-xl hover:scale-[1.01]" data-ad-id="' + adId + '">' +
        // Sponsored banner at top
        '<div class="px-4 py-3 border-b ' + (isPremiumTheme ? 'border-slate-700 bg-slate-700/50' : 'border-slate-100 bg-slate-50') + '">' +
            '<div class="flex items-center justify-between">' +
                '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 ' + sponsoredBg + ' border rounded-lg text-xs font-bold uppercase tracking-wider">' +
                    '<i data-lucide="sparkles" class="w-3.5 h-3.5"></i> SPONSORED' +
                '</span>' +
                '<span class="text-xs font-semibold ' + textSecondary + '">' + companyName + '</span>' +
            '</div>' +
        '</div>' +
        
        // Image at top - full width, proper sizing
        (imageUrl ? 
            '<div class="relative aspect-video w-full overflow-hidden bg-slate-100">' +
                '<img src="' + imageUrl + '" alt="' + title + '" class="w-full h-full object-cover transition-transform duration-500 hover:scale-105" onerror="this.parentElement.innerHTML=\'<div class=\\\'flex flex-col items-center justify-center h-full bg-gradient-to-br from-slate-100 to-slate-200\\\'><i data-lucide=\\\'image-off\\\' class=\\\'w-16 h-16 text-slate-300 mb-2\\\'></i><span class=\\\'text-xs text-slate-400 font-medium\\\'>Image unavailable</span></div>\'">' +
            '</div>' 
            : 
            '<div class="aspect-video w-full bg-gradient-to-br from-slate-200 to-slate-300 flex items-center justify-center">' +
                '<i data-lucide="image" class="w-20 h-20 text-slate-400"></i>' +
            '</div>'
        ) +
        
        // Content below image
        '<div class="p-5">' +
            '<h3 class="font-bold text-xl ' + textPrimary + ' mb-2 line-clamp-2 leading-tight">' + title + '</h3>' +
            (description ? '<p class="text-sm ' + textSecondary + ' mb-4 line-clamp-2">' + description + '</p>' : '') +
            '<a href="' + targetUrl + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + adId + ')" class="block w-full py-3.5 ' + buttonBg + ' text-white rounded-xl text-center font-bold text-base transition-all transform hover:scale-[1.02] active:scale-[0.98]">' +
                '<span class="inline-flex items-center gap-2">' +
                    'Learn More' +
                    '<i data-lucide="external-link" class="w-4 h-4"></i>' +
                '</span>' +
            '</a>' +
        '</div>' +
    '</div>';
}

function trackAdClick(adId) {
    fetch('{$basePath}/api/advertisements/track-click.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ad_id: adId })
    }).catch(err => console.log('[v0] Ad click tracking error:', err));
}

function shouldShowAd(index, totalTransfers, isMobile) {
    // Show ad every 5 transfers on mobile, every 6 on desktop
    const frequency = isMobile ? 5 : 6;
    
    // Don't show ad at position 0
    if (index === 0) return false;
    
    // Show ad after every Nth transfer
    return index > 0 && index % frequency === 0 && allAdverts.length > 0;
}
JS;
    }
}

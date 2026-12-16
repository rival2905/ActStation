export const movable = game => game.game_status === 'scheduled' && !game.is_bye;
export const unscheduled = game => movable(game) && (!game.game_time || !game.venue_court_id);
export const teamName = (game, side) => game['team_'+side]?.team_name || game['team_'+side+'_label'] || 'Belum ditentukan';

// The organizer workspace stores event wall-clock values and labels them WIB.
export const gameTime = value => value ? value.slice(0,16).replace('T',' ') : 'Tanpa waktu';

export function filterGames(games, query, filter) {
    const term = query.trim().toLowerCase();
    return games.filter(game => {
        if (filter === 'pending' && !unscheduled(game)) return false;
        if (filter === 'finished' && game.game_status !== 'finished') return false;
        return [game.match_label,game.round_label,teamName(game,'a'),teamName(game,'b'),game.game_time].join(' ').toLowerCase().includes(term);
    }).sort((a,b) => (a.game_time || 'z').localeCompare(b.game_time || 'z') || a.sort_order-b.sort_order || a.id-b.id);
}

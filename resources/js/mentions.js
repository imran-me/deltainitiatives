/**
 * @mentions. People see and type "@Name"; what is saved is "@[Name](user:3)", so a mention
 * still points to the same person after they change their name.
 * A name that two people share keeps the saved form on screen, so it can't reach the wrong one.
 */
const same = (a, b) => a.toLowerCase() === b.toLowerCase();
const clear = (person, list) => !/[[\]()]/.test(person.name) && list.filter((p) => same(p.name, person.name)).length === 1;
const token = (p) => `@[${p.name}](user:${p.id})`;

export const mentionList = (area) => {
    try { return JSON.parse(area.dataset.mentions || '[]'); } catch { return []; }
};

/** What goes into the message box when someone is chosen. */
export const mentionText = (person, list) => (clear(person, list) ? `@${person.name}` : token(person));

/** "@Name" to the saved form. Longest names first, so "Rasel Mia" is never read as "Rasel". */
export const encodeMentions = (text, list) => [...list]
    .filter((p) => clear(p, list))
    .sort((a, b) => b.name.length - a.name.length)
    .reduce((out, p) => out.replace(
        new RegExp(`(?<![\\w@])@${p.name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}(?![\\p{L}\\p{N}_])`, 'giu'),
        () => token(p),
    ), text);

/** The saved form back to "@Name", for editing a message. */
export const decodeMentions = (text, list) => text.replace(/@\[[^\]]+\]\(user:(\d+)\)/g, (saved, id) => {
    const person = list.find((p) => p.id === Number(id));
    return person ? mentionText(person, list) : saved;
});

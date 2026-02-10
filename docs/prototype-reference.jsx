import { useState, useRef, useEffect, useCallback } from "react";

// ─── Config & Data ───────────────────────────────────────────────
const fonts = {
  display: "'Playfair Display', 'Georgia', serif",
  body: "'DM Sans', 'Segoe UI', system-ui, sans-serif",
};

const C = {
  bg: "#0b0b1a", bgAlt: "#0f1629", surface: "rgba(255,255,255,0.03)",
  border: "rgba(255,255,255,0.06)", borderLight: "rgba(255,255,255,0.1)",
  text: "#e2e8f0", textMuted: "#64748b", textDim: "#475569",
  accent: "#e2a93b", accentDark: "#d4942a",
  like: "#10b981", likeBg: "rgba(16,185,129,0.08)", likeBorder: "rgba(16,185,129,0.2)",
  dislike: "#ef4444", dislikeBg: "rgba(239,68,68,0.06)", dislikeBorder: "rgba(239,68,68,0.15)",
  maybe: "#f59e0b", maybeBg: "rgba(245,158,11,0.08)", maybeBorder: "rgba(245,158,11,0.2)",
  superLike: "#eab308", superLikeBg: "rgba(234,179,8,0.1)", superLikeBorder: "rgba(234,179,8,0.25)",
};

const TEMPLATES = [
  { icon: "🎁", label: "Gift ideas", prompt: "Personalised gift ideas for [person] who loves [interests]" },
  { icon: "🏢", label: "Business names", prompt: "Business name ideas for a [type] company that [does what]" },
  { icon: "🍽️", label: "Dinner ideas", prompt: "Dinner recipes for tonight using [ingredients/constraints]" },
  { icon: "🏖️", label: "Holiday spots", prompt: "Holiday destination ideas for [group] who enjoy [activities] with a budget of [£X]" },
  { icon: "📚", label: "Book recs", prompt: "Book recommendations for someone who loved [books/genres]" },
  { icon: "🏠", label: "Home projects", prompt: "Weekend home improvement project ideas for [space/budget]" },
];

const DISLIKE_REASONS = ["Too generic", "Too expensive", "Not their style", "Already have it", "Not practical"];

const SAMPLE_CARDS = [
  { title: "Personalised Star Map Print", description: "A custom map of the night sky from a meaningful date — wedding anniversary, birthday, or first date. Professionally framed and ready to hang." },
  { title: "Experience Day Voucher", description: "A hot air balloon ride over the Cotswolds, a spa day at Champneys, or a cooking class with a professional chef. Something memorable over material." },
  { title: "Custom Illustrated Family Portrait", description: "Commission an artist to create a stylised illustration of your whole family, pets included. Available in watercolour, line art, or pop art styles." },
  { title: "Engraved Wooden Watch", description: "A minimalist walnut or bamboo watch with a personal message laser-engraved on the caseback. Sustainable, unique, and surprisingly affordable." },
  { title: "Artisan Coffee Subscription", description: "Six months of freshly roasted, single-origin coffee delivered monthly from independent UK roasters. Includes tasting notes and brewing tips." },
  { title: "Personalised Recipe Book", description: "A beautifully bound hardback of your family's favourite recipes, typeset in handwritten style with photos and the stories behind each dish." },
  { title: "Cotswolds Weekend Away", description: "An open voucher for a weekend at a cosy stone cottage with a wood burner. Flexible dates, dog-friendly options available." },
  { title: "Custom Spotify Plaque", description: "Acrylic or oak plaque with a scannable Spotify code of 'your song', complete with album art and a meaningful date." },
  { title: "Handmade Leather Journal", description: "Premium Italian leather journal with their initials embossed on the cover. Refillable, designed to age beautifully over years of use." },
  { title: "Indoor Smart Herb Garden", description: "Self-watering LED growing system that grows fresh basil, coriander, and mint year-round on the kitchen counter. Perfect for someone who loves cooking." },
];

const REFINED_CARDS = [
  { title: "Photography Workshop Day", description: "A full-day landscape photography course in the Peak District with a professional photographer. Includes editing session and printed portfolio." },
  { title: "Personalised Hiking Map Print", description: "A custom OS-style map print centred on their favourite walking route or a meaningful location, with personal annotations and oak frame." },
  { title: "Cookery School Experience", description: "A half-day course at Bread Ahead or a local cookery school. Options from sourdough masterclass to Thai street food techniques." },
  { title: "Camera Lens Travel Mug + Photo Book", description: "A novelty camera lens insulated travel mug paired with a hardback Cewe photo book of your best shared adventures together." },
  { title: "National Trust Annual Membership", description: "Access to hundreds of historic houses, gardens, and countryside walks across the UK. Gift-wrapped card with a personal message included." },
];

const DEMO_SESSIONS = [
  { id: "s1", title: "Birthday gift ideas for Jess", status: "active", currentRound: 2, liked: 4, superLiked: 1, maybe: 2, rounds: 2, date: "Today", prompt: "Personalised gift ideas for my wife who loves photography, hiking, and cooking" },
  { id: "s2", title: "Business name ideas for SaaS", status: "completed", liked: 3, superLiked: 1, maybe: 0, rounds: 3, date: "Yesterday", prompt: "Business name ideas for a website building SaaS targeting UK professional services" },
];

// ─── Shared UI Components ────────────────────────────────────────
const Label = ({ children, color = C.accent }) => (
  <div style={{ fontSize: "0.7rem", fontWeight: 600, color, textTransform: "uppercase", letterSpacing: "0.18em", marginBottom: "10px", fontFamily: fonts.body }}>{children}</div>
);

const Badge = ({ children, color, bg, border }) => (
  <span style={{ display: "inline-block", fontSize: "0.63rem", fontWeight: 700, color, background: bg, border: `1px solid ${border}`, borderRadius: "6px", padding: "2px 8px", fontFamily: fonts.body, textTransform: "uppercase", letterSpacing: "0.06em" }}>{children}</span>
);

const Panel = ({ children, style = {} }) => (
  <div style={{ background: C.surface, borderRadius: "14px", border: `1px solid ${C.border}`, padding: "20px", ...style }}>{children}</div>
);

const Btn = ({ children, onClick, primary, style = {}, disabled }) => (
  <button onClick={onClick} disabled={disabled} style={{
    padding: "14px 24px", border: primary ? "none" : `1px solid ${C.border}`,
    borderRadius: "12px", fontSize: "0.92rem", fontWeight: primary ? 700 : 600,
    cursor: disabled ? "default" : "pointer", fontFamily: fonts.body,
    transition: "all 0.2s", opacity: disabled ? 0.4 : 1,
    background: primary ? `linear-gradient(135deg, ${C.accent}, ${C.accentDark})` : C.surface,
    color: primary ? C.bg : C.textMuted, ...style,
  }}>{children}</button>
);

const BackLink = ({ onClick, label = "← Back" }) => (
  <button onClick={onClick} style={{ background: "none", border: "none", color: C.textMuted, fontSize: "0.85rem", cursor: "pointer", fontFamily: fonts.body, padding: "8px 0", marginTop: "16px" }}>{label}</button>
);

const PageWrap = ({ children }) => (
  <div style={{ padding: "24px", maxWidth: "480px", margin: "0 auto", minHeight: "100vh" }}>{children}</div>
);

// ─── Swipe Card ──────────────────────────────────────────────────
function SwipeCard({ card, onSwipe, isTop, isCarriedForward, seenCount }) {
  const start = useRef({ x: 0, y: 0 });
  const dragging = useRef(false);
  const lastTap = useRef(0);
  const [off, setOff] = useState({ x: 0, y: 0 });
  const [decision, setDecision] = useState(null);
  const [exiting, setExiting] = useState(false);

  const calc = (dx, dy) => {
    if (dy < -80 && Math.abs(dy) > Math.abs(dx)) return "maybe";
    if (dx > 100) return "liked";
    if (dx < -100) return "disliked";
    return null;
  };

  const onStart = (x, y) => { if (!isTop || exiting) return; dragging.current = true; start.current = { x, y }; };
  const onMove = (x, y) => {
    if (!dragging.current || !isTop) return;
    const dx = x - start.current.x, dy = y - start.current.y;
    setOff({ x: dx, y: dy }); setDecision(calc(dx, dy));
  };
  const onEnd = () => {
    if (!dragging.current || !isTop) return;
    dragging.current = false;
    const d = calc(off.x, off.y);
    if (d) {
      setExiting(true);
      const exits = { liked: { x: 500, y: 0 }, disliked: { x: -500, y: 0 }, maybe: { x: 0, y: -600 } };
      setOff(exits[d]);
      setTimeout(() => onSwipe(d), 280);
    } else { setOff({ x: 0, y: 0 }); setDecision(null); }
  };

  const handleTap = () => {
    if (!isTop || dragging.current) return;
    const now = Date.now();
    if (now - lastTap.current < 350) {
      setExiting(true); setDecision("super_liked");
      setOff({ x: 400, y: -100 });
      setTimeout(() => onSwipe("super_liked"), 280);
      lastTap.current = 0;
    } else { lastTap.current = now; }
  };

  const rot = off.x * 0.06;
  const overlays = {
    liked: { label: "👍 Like", color: C.like, bg: "rgba(16,185,129,0.12)", rot: -12 },
    disliked: { label: "👎 Nope", color: C.dislike, bg: "rgba(239,68,68,0.12)", rot: 12 },
    maybe: { label: "🤔 Maybe", color: C.maybe, bg: "rgba(245,158,11,0.12)", rot: 0 },
    super_liked: { label: "⭐ Love It!", color: C.superLike, bg: "rgba(234,179,8,0.12)", rot: -8 },
  };
  const ov = decision && overlays[decision];

  return (
    <div
      onMouseDown={e => onStart(e.clientX, e.clientY)} onMouseMove={e => onMove(e.clientX, e.clientY)}
      onMouseUp={onEnd} onMouseLeave={() => dragging.current && onEnd()}
      onTouchStart={e => onStart(e.touches[0].clientX, e.touches[0].clientY)}
      onTouchMove={e => { e.preventDefault(); onMove(e.touches[0].clientX, e.touches[0].clientY); }}
      onTouchEnd={onEnd} onClick={handleTap}
      className="absolute w-full"
      style={{
        transform: `translateX(${off.x}px) translateY(${(isTop ? 0 : 10) + off.y}px) rotate(${rot}deg) scale(${isTop ? 1 : 0.95})`,
        transition: dragging.current ? "none" : "all 0.32s cubic-bezier(0.22,1,0.36,1)",
        opacity: isTop ? 1 : 0.5, zIndex: isTop ? 10 : 5,
        touchAction: "none", userSelect: "none", cursor: isTop ? "grab" : "default",
      }}
    >
      <div style={{
        borderRadius: "18px", overflow: "hidden", position: "relative",
        background: "linear-gradient(145deg, #161b2e 0%, #111827 40%, #0d1520 100%)",
        boxShadow: "0 24px 64px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.04)", minHeight: "300px",
      }}>
        {/* Badges */}
        {isTop && (isCarriedForward || seenCount > 1) && (
          <div style={{ position: "absolute", top: 16, right: 16, zIndex: 15, display: "flex", gap: "6px" }}>
            {isCarriedForward && <Badge color={C.maybe} bg={C.maybeBg} border={C.maybeBorder}>↩ From last round</Badge>}
            {seenCount > 1 && <Badge color={C.maybe} bg={C.maybeBg} border={C.maybeBorder}>Seen {seenCount}x</Badge>}
          </div>
        )}

        {/* Decision overlay */}
        {ov && isTop && (
          <div style={{
            position: "absolute", inset: 0, display: "flex", alignItems: "center", justifyContent: "center",
            zIndex: 20, background: ov.bg, border: `3px solid ${ov.color}`, borderRadius: "18px",
          }}>
            <span style={{
              fontSize: "2.6rem", fontWeight: 800, color: ov.color,
              transform: `rotate(${ov.rot}deg)`, textTransform: "uppercase",
              letterSpacing: "0.08em", textShadow: "0 2px 12px rgba(0,0,0,0.4)", fontFamily: fonts.body,
            }}>{ov.label}</span>
          </div>
        )}

        <div style={{ padding: "30px 26px", minHeight: "300px", display: "flex", flexDirection: "column", justifyContent: "center" }}>
          <Label>Suggestion</Label>
          <h2 style={{ fontSize: "1.5rem", fontWeight: 700, color: C.text, lineHeight: 1.25, marginBottom: "14px", fontFamily: fonts.display }}>{card.title}</h2>
          <p style={{ fontSize: "0.93rem", color: C.textMuted, lineHeight: 1.75, fontFamily: fonts.body }}>{card.description}</p>
        </div>
      </div>
    </div>
  );
}

// ─── Action Buttons (4 actions) ──────────────────────────────────
function ActionButtons({ onSwipe }) {
  const btn = (color, size, child, action) => (
    <button onClick={() => onSwipe(action)} style={{
      width: size, height: size, borderRadius: "50%", background: `${color}11`,
      border: `2px solid ${color}`, color, fontSize: size === "52px" ? "1.2rem" : "1rem",
      cursor: "pointer", display: "flex", alignItems: "center", justifyContent: "center",
      transition: "all 0.15s", outline: "none",
    }}>{child}</button>
  );
  return (
    <div style={{ display: "flex", justifyContent: "center", alignItems: "center", gap: "14px", marginTop: "18px" }}>
      {btn(C.dislike, "52px", "✕", "disliked")}
      {btn(C.maybe, "44px", "?", "maybe")}
      {btn(C.like, "52px", "♥", "liked")}
      {btn(C.superLike, "44px", "⭐", "super_liked")}
    </div>
  );
}

// ─── Dislike Reason Chips ────────────────────────────────────────
function DislikeReasons({ onSelect, onDismiss }) {
  useEffect(() => { const t = setTimeout(onDismiss, 2500); return () => clearTimeout(t); }, [onDismiss]);
  return (
    <div style={{
      position: "absolute", bottom: "120px", left: "50%", transform: "translateX(-50%)",
      background: "#1e293b", border: `1px solid ${C.border}`, borderRadius: "14px",
      padding: "12px 16px", zIndex: 30, width: "90%", maxWidth: "400px",
      boxShadow: "0 12px 40px rgba(0,0,0,0.5)",
      animation: "fadeSlideUp 0.2s ease-out",
    }}>
      <p style={{ fontSize: "0.72rem", color: C.textDim, fontFamily: fonts.body, marginBottom: "8px", textAlign: "center" }}>Why not this one? (optional)</p>
      <div style={{ display: "flex", flexWrap: "wrap", gap: "6px", justifyContent: "center" }}>
        {DISLIKE_REASONS.map(r => (
          <button key={r} onClick={() => onSelect(r)} style={{
            background: C.dislikeBg, border: `1px solid ${C.dislikeBorder}`, borderRadius: "16px",
            padding: "5px 12px", color: C.dislike, fontSize: "0.73rem", fontFamily: fonts.body,
            cursor: "pointer", transition: "all 0.15s",
          }}>{r}</button>
        ))}
      </div>
    </div>
  );
}

// ─── Toast ───────────────────────────────────────────────────────
function Toast({ message, onDismiss }) {
  useEffect(() => { const t = setTimeout(onDismiss, 2500); return () => clearTimeout(t); }, [onDismiss]);
  return (
    <div style={{
      position: "fixed", bottom: 32, left: "50%", transform: "translateX(-50%)",
      background: "#1e293b", border: `1px solid ${C.border}`, borderRadius: "10px",
      padding: "12px 20px", zIndex: 100, color: C.text, fontSize: "0.85rem",
      fontFamily: fonts.body, boxShadow: "0 8px 32px rgba(0,0,0,0.5)",
    }}>{message}</div>
  );
}

// ─── SCREENS ─────────────────────────────────────────────────────

// Dashboard
function DashboardScreen({ sessions, onNew, onSelect }) {
  const inP = sessions.filter(s => s.status === "active");
  const done = sessions.filter(s => s.status === "completed");

  const SessionCard = ({ s }) => (
    <div onClick={() => onSelect(s)} style={{
      background: C.surface, border: `1px solid ${C.border}`, borderRadius: "12px",
      padding: "16px 18px", marginBottom: "10px", cursor: "pointer", transition: "all 0.2s",
    }}>
      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
        <h3 style={{ fontSize: "0.93rem", fontWeight: 600, color: C.text, fontFamily: fonts.body }}>{s.title}</h3>
        {s.status === "active"
          ? <Badge color={C.accent} bg={`${C.accent}15`} border={`${C.accent}30`}>Round {s.currentRound}</Badge>
          : <Badge color={C.like} bg={C.likeBg} border={C.likeBorder}>✓ Done</Badge>}
      </div>
      <p style={{ fontSize: "0.78rem", color: C.textDim, marginTop: "6px", fontFamily: fonts.body }}>
        {s.superLiked > 0 && `${s.superLiked} ⭐ · `}{s.liked} liked{s.maybe > 0 ? ` · ${s.maybe} maybe` : ""} · {s.rounds} round{s.rounds > 1 ? "s" : ""} · {s.date}
      </p>
    </div>
  );

  return (
    <PageWrap>
      <div style={{ textAlign: "center", paddingTop: "24px", marginBottom: "30px" }}>
        <div style={{ fontSize: "2.2rem", marginBottom: "6px" }}>🃏</div>
        <h1 style={{ fontSize: "1.7rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: "4px" }}>SwipeDecide</h1>
        <p style={{ fontSize: "0.83rem", color: C.textDim, fontFamily: fonts.body }}>Swipe your way to better decisions</p>
      </div>

      <Btn primary onClick={onNew} style={{ width: "100%", marginBottom: "24px", padding: "16px" }}>+ New Session</Btn>

      {/* Preference Profile Indicator */}
      <div style={{
        background: `${C.accent}08`, border: `1px solid ${C.accent}20`, borderRadius: "10px",
        padding: "12px 16px", marginBottom: "20px", display: "flex", alignItems: "center", gap: "10px",
      }}>
        <span style={{ fontSize: "1.1rem" }}>🧠</span>
        <div>
          <p style={{ fontSize: "0.78rem", color: C.accent, fontFamily: fonts.body, fontWeight: 600 }}>Preference profile active</p>
          <p style={{ fontSize: "0.7rem", color: C.textDim, fontFamily: fonts.body }}>Prefers experiences over physical items · Budget: £25-75</p>
        </div>
      </div>

      {sessions.length === 0 ? (
        <Panel style={{ textAlign: "center", padding: "40px 20px" }}>
          <p style={{ color: C.textMuted, fontFamily: fonts.body, fontSize: "0.9rem", marginBottom: "6px" }}>No sessions yet</p>
          <p style={{ color: C.textDim, fontFamily: fonts.body, fontSize: "0.8rem" }}>Start a new session to get AI-generated ideas you can swipe through</p>
        </Panel>
      ) : (
        <>
          {inP.length > 0 && <><Label>In Progress</Label>{inP.map(s => <SessionCard key={s.id} s={s} />)}</>}
          {done.length > 0 && <div style={{ marginTop: inP.length ? "18px" : 0 }}><Label>Completed</Label>{done.map(s => <SessionCard key={s.id} s={s} />)}</div>}
        </>
      )}

      {/* Settings link */}
      <div style={{ textAlign: "center", marginTop: "28px" }}>
        <button style={{ background: "none", border: "none", color: C.textDim, fontSize: "0.8rem", cursor: "pointer", fontFamily: fonts.body }}>⚙️ Settings</button>
      </div>
    </PageWrap>
  );
}

// Prompt Entry with Enhancement + Context Cards
function PromptScreen({ onSubmit, onBack }) {
  const [prompt, setPrompt] = useState("");
  const [enhancing, setEnhancing] = useState(false);
  const [enhanced, setEnhanced] = useState(null);
  const [contextQs, setContextQs] = useState(null);
  const [contextAnswers, setContextAnswers] = useState({});

  const handleEnhance = () => {
    setEnhancing(true);
    setTimeout(() => {
      setEnhancing(false);
      setEnhanced("Thoughtful, personalised gift ideas for my wife who is passionate about landscape photography, hillwalking in the UK countryside, and cooking from scratch. She values experiences and quality craftsmanship over mass-produced items. Budget flexible but ideally £25-100.");
      setContextQs([
        { q: "What's the occasion?", opts: ["Birthday", "Christmas", "Anniversary", "Just because"] },
        { q: "What's your budget?", opts: ["Under £25", "£25-50", "£50-100", "£100+"] },
        { q: "Preference style?", opts: ["Practical & useful", "Sentimental", "Experience/adventure", "Luxury treat"] },
      ]);
    }, 1500);
  };

  const selectCtx = (qi, val) => setContextAnswers(p => ({ ...p, [qi]: val }));

  return (
    <PageWrap>
      <BackLink onClick={onBack} label="← Dashboard" />
      <div style={{ textAlign: "center", margin: "20px 0 24px" }}>
        <h1 style={{ fontSize: "1.35rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: "6px" }}>New Session</h1>
        <p style={{ fontSize: "0.83rem", color: C.textDim, fontFamily: fonts.body }}>What are you trying to decide?</p>
      </div>

      {/* Template chips */}
      <div style={{ display: "flex", flexWrap: "wrap", gap: "7px", marginBottom: "18px" }}>
        {TEMPLATES.map((t, i) => (
          <button key={i} onClick={() => { setPrompt(t.prompt); setEnhanced(null); setContextQs(null); }} style={{
            background: prompt === t.prompt ? `${C.accent}20` : C.surface,
            border: `1px solid ${prompt === t.prompt ? `${C.accent}50` : C.border}`,
            borderRadius: "20px", padding: "6px 13px",
            color: prompt === t.prompt ? C.accent : C.textMuted,
            fontSize: "0.76rem", fontWeight: 500, cursor: "pointer", fontFamily: fonts.body,
            transition: "all 0.2s", display: "flex", alignItems: "center", gap: "4px",
          }}><span>{t.icon}</span> {t.label}</button>
        ))}
      </div>

      <Panel>
        <Label>Your prompt</Label>
        <textarea value={prompt} onChange={e => { setPrompt(e.target.value); setEnhanced(null); setContextQs(null); }} rows={4}
          placeholder="Describe what you're looking for — be specific about context, preferences, and any constraints..."
          style={{
            width: "100%", background: "rgba(0,0,0,0.3)", border: `1px solid ${C.border}`,
            borderRadius: "10px", padding: "14px", color: C.text, fontSize: "0.88rem",
            resize: "vertical", outline: "none", fontFamily: fonts.body, lineHeight: 1.65, boxSizing: "border-box",
          }} />
        <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginTop: "8px" }}>
          <p style={{ fontSize: "0.72rem", color: C.textDim, fontFamily: fonts.body }}>The more detail, the better the suggestions</p>
          {prompt.length >= 10 && !enhanced && (
            <button onClick={handleEnhance} disabled={enhancing} style={{
              background: "none", border: `1px solid ${C.accent}40`, borderRadius: "8px",
              padding: "4px 10px", color: C.accent, fontSize: "0.72rem", fontFamily: fonts.body,
              cursor: "pointer", opacity: enhancing ? 0.5 : 1,
            }}>{enhancing ? "Enhancing..." : "✨ Enhance"}</button>
          )}
        </div>
      </Panel>

      {/* Enhanced prompt */}
      {enhanced && (
        <Panel style={{ marginTop: "14px", borderColor: `${C.accent}30` }}>
          <Label>✨ Enhanced prompt</Label>
          <textarea value={enhanced} onChange={e => setEnhanced(e.target.value)} rows={4} style={{
            width: "100%", background: "rgba(0,0,0,0.3)", border: `1px solid ${C.accent}25`,
            borderRadius: "10px", padding: "14px", color: C.text, fontSize: "0.85rem",
            resize: "vertical", outline: "none", fontFamily: fonts.body, lineHeight: 1.6, boxSizing: "border-box",
          }} />
          <div style={{ display: "flex", gap: "8px", marginTop: "10px" }}>
            <button onClick={() => { setPrompt(enhanced); setEnhanced(null); }} style={{
              background: `${C.accent}15`, border: `1px solid ${C.accent}30`, borderRadius: "8px",
              padding: "6px 14px", color: C.accent, fontSize: "0.78rem", fontFamily: fonts.body, cursor: "pointer",
            }}>Use enhanced</button>
            <button onClick={() => setEnhanced(null)} style={{
              background: "none", border: `1px solid ${C.border}`, borderRadius: "8px",
              padding: "6px 14px", color: C.textDim, fontSize: "0.78rem", fontFamily: fonts.body, cursor: "pointer",
            }}>Keep original</button>
          </div>
        </Panel>
      )}

      {/* Context cards */}
      {contextQs && (
        <Panel style={{ marginTop: "14px" }}>
          <Label>Quick context (optional)</Label>
          {contextQs.map((cq, qi) => (
            <div key={qi} style={{ marginBottom: qi < contextQs.length - 1 ? "14px" : 0 }}>
              <p style={{ fontSize: "0.8rem", color: C.text, fontFamily: fonts.body, marginBottom: "7px", fontWeight: 500 }}>{cq.q}</p>
              <div style={{ display: "flex", flexWrap: "wrap", gap: "6px" }}>
                {cq.opts.map(opt => (
                  <button key={opt} onClick={() => selectCtx(qi, opt)} style={{
                    background: contextAnswers[qi] === opt ? `${C.like}18` : C.surface,
                    border: `1px solid ${contextAnswers[qi] === opt ? C.like : C.border}`,
                    borderRadius: "16px", padding: "5px 12px",
                    color: contextAnswers[qi] === opt ? C.like : C.textMuted,
                    fontSize: "0.76rem", fontFamily: fonts.body, cursor: "pointer", transition: "all 0.15s",
                  }}>{opt}</button>
                ))}
              </div>
            </div>
          ))}
          <button onClick={() => setContextQs(null)} style={{
            background: "none", border: "none", color: C.textDim, fontSize: "0.72rem",
            cursor: "pointer", fontFamily: fonts.body, marginTop: "10px",
          }}>Skip these →</button>
        </Panel>
      )}

      <Btn primary onClick={() => onSubmit(enhanced || prompt)} disabled={prompt.trim().length < 10}
        style={{ width: "100%", marginTop: "16px", padding: "16px" }}>
        Generate Ideas ✨
      </Btn>
    </PageWrap>
  );
}

// Loading
function LoadingScreen() {
  const [dots, setDots] = useState("");
  useEffect(() => { const i = setInterval(() => setDots(d => d.length >= 3 ? "" : d + "."), 500); return () => clearInterval(i); }, []);
  return (
    <div style={{ display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", minHeight: "100vh", padding: "24px" }}>
      <div style={{ width: 56, height: 56, borderRadius: "50%", border: `3px solid ${C.border}`, borderTopColor: C.accent, animation: "spin 1s linear infinite" }} />
      <style>{`@keyframes spin{to{transform:rotate(360deg)}} @keyframes fadeSlideUp{from{opacity:0;transform:translate(-50%,10px)}to{opacity:1;transform:translate(-50%,0)}}`}</style>
      <p style={{ marginTop: 20, color: C.textMuted, fontFamily: fonts.body, fontSize: "0.9rem" }}>Generating ideas{dots}</p>
      <p style={{ color: C.textDim, fontFamily: fonts.body, fontSize: "0.78rem", marginTop: 6 }}>This usually takes a few seconds</p>
    </div>
  );
}

// Swipe View
function SwipeScreen({ cards, round, currentIndex, totalInRound, onSwipe, onUndo, canUndo, showReasons, onReasonSelect, onReasonDismiss }) {
  const remaining = cards.slice(currentIndex, currentIndex + 2).reverse();
  return (
    <PageWrap>
      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginTop: 12, marginBottom: 14 }}>
        <Label>Round {round}</Label>
        <span style={{ fontSize: "0.83rem", color: C.textMuted, fontFamily: fonts.body }}>{currentIndex + 1} of {totalInRound}</span>
      </div>
      <div style={{ height: 3, background: C.border, borderRadius: 2, marginBottom: 26, overflow: "hidden" }}>
        <div style={{ height: "100%", width: `${(currentIndex / totalInRound) * 100}%`, background: `linear-gradient(90deg, ${C.accent}, ${C.like})`, borderRadius: 2, transition: "width 0.35s ease" }} />
      </div>
      <div style={{ position: "relative", height: 320, marginBottom: 8 }}>
        {remaining.map((card, i, arr) => (
          <SwipeCard key={card.id} card={card} isTop={i === arr.length - 1} onSwipe={onSwipe}
            isCarriedForward={card.carriedForward} seenCount={card.seenCount || 0} />
        ))}
        {showReasons && <DislikeReasons onSelect={onReasonSelect} onDismiss={onReasonDismiss} />}
      </div>
      <ActionButtons onSwipe={onSwipe} />
      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginTop: 16 }}>
        <p style={{ color: C.textDim, fontSize: "0.72rem", fontFamily: fonts.body }}>Swipe: right=like · left=pass · up=maybe · double-tap=⭐</p>
        {canUndo && (
          <button onClick={onUndo} style={{ background: "none", border: "none", color: C.textDim, fontSize: "0.75rem", cursor: "pointer", fontFamily: fonts.body }}>↩ Undo</button>
        )}
      </div>
    </PageWrap>
  );
}

// Round Summary
function SummaryScreen({ superLiked, liked, disliked, maybe, round, onRefine, onDone }) {
  const [refinement, setRefinement] = useState("Generate more options like my liked items and avoid ideas similar to my disliked items");
  const total = superLiked.length + liked.length + disliked.length + maybe.length;

  const Group = ({ title, items, color, bg, border, emoji, note }) => {
    if (!items.length) return null;
    return (
      <div style={{ marginBottom: 16 }}>
        <div style={{ display: "flex", alignItems: "center", gap: 8, marginBottom: 8 }}>
          <span style={{ fontSize: "0.73rem", fontWeight: 600, color, textTransform: "uppercase", letterSpacing: "0.12em", fontFamily: fonts.body }}>{emoji} {title}</span>
          <span style={{ fontSize: "0.68rem", color: C.textDim, fontFamily: fonts.body }}>({items.length})</span>
        </div>
        {items.map(card => (
          <div key={card.id} style={{ background: bg, border: `1px solid ${border}`, borderRadius: "10px", padding: "10px 14px", marginBottom: 6, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
            <span style={{ fontWeight: 600, color: C.text, fontSize: "0.84rem", fontFamily: fonts.body }}>{card.title}</span>
            <div style={{ display: "flex", gap: 4 }}>
              {card.carriedForward && <Badge color={C.maybe} bg={C.maybeBg} border={C.maybeBorder}>↩</Badge>}
              {card.dislikeReason && <Badge color={C.dislike} bg={C.dislikeBg} border={C.dislikeBorder}>{card.dislikeReason}</Badge>}
            </div>
          </div>
        ))}
        {note && <p style={{ fontSize: "0.7rem", color, fontFamily: fonts.body, marginTop: -2, fontStyle: "italic" }}>{note}</p>}
      </div>
    );
  };

  return (
    <PageWrap>
      <div style={{ textAlign: "center", marginTop: 18, marginBottom: 22 }}>
        <h2 style={{ fontSize: "1.3rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: 6 }}>Round {round} Complete 🎉</h2>
        <p style={{ color: C.textMuted, fontSize: "0.83rem", fontFamily: fonts.body }}>
          {superLiked.length > 0 && `${superLiked.length} ⭐ · `}{liked.length} liked · {maybe.length} maybe · {disliked.length} passed — of {total}
        </p>
      </div>

      <Group title="Loved" items={superLiked} color={C.superLike} bg={C.superLikeBg} border={C.superLikeBorder} emoji="⭐" />
      <Group title="Liked" items={liked} color={C.like} bg={C.likeBg} border={C.likeBorder} emoji="👍" />
      <Group title="Maybe" items={maybe} color={C.maybe} bg={C.maybeBg} border={C.maybeBorder} emoji="🤔" note="These will carry forward to the next round" />
      <Group title="Passed" items={disliked} color={C.dislike} bg={C.dislikeBg} border={C.dislikeBorder} emoji="👎" />

      <Panel style={{ marginBottom: 14 }}>
        <Label>Refinement guidance</Label>
        <textarea value={refinement} onChange={e => setRefinement(e.target.value)} rows={3} style={{
          width: "100%", background: "rgba(0,0,0,0.3)", border: `1px solid ${C.border}`,
          borderRadius: 9, padding: 12, color: C.text, fontSize: "0.83rem", resize: "vertical",
          outline: "none", fontFamily: fonts.body, lineHeight: 1.55, boxSizing: "border-box",
        }} />
      </Panel>
      <div style={{ display: "flex", gap: 10 }}>
        <Btn onClick={onDone} style={{ flex: 1 }}>I'm Done</Btn>
        <Btn primary onClick={() => onRefine(refinement)} style={{ flex: 2 }}>Refine & Next Round →</Btn>
      </div>
    </PageWrap>
  );
}

// Done Screen
function DoneScreen({ allItems, onExport, onNew, onDashboard }) {
  const superLiked = allItems.filter(c => c.swipeStatus === "super_liked");
  const liked = allItems.filter(c => c.swipeStatus === "liked" || c.swipeStatus === "maybe");

  const ItemCard = ({ card, idx }) => (
    <div style={{
      background: card.swipeStatus === "super_liked" ? C.superLikeBg : C.likeBg,
      border: `1px solid ${card.swipeStatus === "super_liked" ? C.superLikeBorder : C.likeBorder}`,
      borderRadius: 12, padding: "13px 16px", marginBottom: 8, display: "flex", gap: 12, alignItems: "flex-start",
    }}>
      <span style={{ color: card.swipeStatus === "super_liked" ? C.superLike : C.like, fontWeight: 700, fontSize: "0.8rem", fontFamily: fonts.body, marginTop: 2, minWidth: 20 }}>
        {card.swipeStatus === "super_liked" ? "⭐" : idx}
      </span>
      <div>
        <div style={{ fontWeight: 600, color: C.text, fontSize: "0.88rem", fontFamily: fonts.body }}>{card.title}</div>
        <div style={{ color: C.textDim, fontSize: "0.76rem", marginTop: 4, fontFamily: fonts.body, lineHeight: 1.5 }}>{card.description}</div>
      </div>
    </div>
  );

  return (
    <PageWrap>
      <div style={{ textAlign: "center", marginTop: 28, marginBottom: 24 }}>
        <div style={{ fontSize: "2.8rem", marginBottom: 10 }}>✅</div>
        <h2 style={{ fontSize: "1.35rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: 6 }}>Session Complete</h2>
        <p style={{ color: C.textMuted, fontSize: "0.86rem", fontFamily: fonts.body }}>
          {superLiked.length > 0 && `${superLiked.length} loved · `}{liked.length} liked
        </p>
      </div>

      {superLiked.length > 0 && (
        <div style={{ marginBottom: 12 }}>
          <Label color={C.superLike}>⭐ Loved</Label>
          {superLiked.map((c, i) => <ItemCard key={c.id} card={c} idx={i + 1} />)}
        </div>
      )}
      {liked.length > 0 && (
        <div style={{ marginBottom: 20 }}>
          <Label>👍 Liked</Label>
          {liked.map((c, i) => <ItemCard key={c.id} card={c} idx={i + 1} />)}
        </div>
      )}

      {/* Export options */}
      <Panel style={{ marginBottom: 14 }}>
        <Label>Export</Label>
        <div style={{ display: "flex", gap: 8, flexWrap: "wrap" }}>
          {["📋 Copy to clipboard", "📄 Download PDF", "🔗 Share link"].map((l, i) => (
            <button key={i} onClick={() => onExport(l)} style={{
              background: C.surface, border: `1px solid ${C.border}`, borderRadius: 8,
              padding: "8px 13px", color: C.textMuted, fontSize: "0.76rem", fontFamily: fonts.body, cursor: "pointer",
            }}>{l}</button>
          ))}
        </div>
      </Panel>

      {/* Preference update */}
      <Panel style={{ marginBottom: 14, borderColor: `${C.accent}25` }}>
        <Label>🧠 Preference profile update</Label>
        <p style={{ fontSize: "0.8rem", color: C.textMuted, fontFamily: fonts.body, lineHeight: 1.6, marginBottom: 10 }}>
          Based on this session, we suggest adding:
        </p>
        {["Prefers experiences & workshops over physical items", "Interested in UK countryside / outdoor activities", "Appreciates personalised & handmade craftsmanship"].map((u, i) => (
          <div key={i} style={{ display: "flex", alignItems: "center", gap: 8, marginBottom: 6 }}>
            <span style={{ color: C.like, fontSize: "0.75rem" }}>+</span>
            <span style={{ fontSize: "0.8rem", color: C.text, fontFamily: fonts.body, flex: 1 }}>{u}</span>
            <button style={{ background: C.likeBg, border: `1px solid ${C.likeBorder}`, borderRadius: 6, padding: "3px 8px", color: C.like, fontSize: "0.65rem", fontFamily: fonts.body, cursor: "pointer" }}>Accept</button>
          </div>
        ))}
      </Panel>

      <div style={{ display: "flex", gap: 10 }}>
        <Btn onClick={onDashboard} style={{ flex: 1 }}>Dashboard</Btn>
        <Btn primary onClick={onNew} style={{ flex: 1 }}>New Session</Btn>
      </div>
    </PageWrap>
  );
}

// Session Detail with Collaboration
function SessionDetailScreen({ session, onBack, onContinue }) {
  const [showCollab, setShowCollab] = useState(false);
  return (
    <PageWrap>
      <BackLink onClick={onBack} label="← Dashboard" />
      <div style={{ marginTop: 18, marginBottom: 22 }}>
        <h2 style={{ fontSize: "1.25rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: 6 }}>{session.title}</h2>
        <p style={{ color: C.textDim, fontSize: "0.8rem", fontFamily: fonts.body }}>{session.date} · {session.rounds} round{session.rounds > 1 ? "s" : ""}</p>
      </div>

      <Panel style={{ marginBottom: 14 }}>
        <Label>Original prompt</Label>
        <p style={{ color: C.textMuted, fontSize: "0.83rem", fontFamily: fonts.body, lineHeight: 1.6 }}>"{session.prompt}"</p>
      </Panel>

      <Label>Rounds</Label>
      {Array.from({ length: session.rounds }, (_, i) => (
        <div key={i} style={{ display: "flex", gap: 14, marginBottom: 12, alignItems: "flex-start" }}>
          <div style={{
            width: 28, height: 28, borderRadius: "50%", flexShrink: 0,
            background: i === session.rounds - 1 ? `${C.accent}25` : C.surface,
            border: `2px solid ${i === session.rounds - 1 ? C.accent : C.border}`,
            display: "flex", alignItems: "center", justifyContent: "center",
            fontSize: "0.7rem", fontWeight: 700, color: i === session.rounds - 1 ? C.accent : C.textDim, fontFamily: fonts.body,
          }}>{i + 1}</div>
          <div style={{ background: C.surface, border: `1px solid ${C.border}`, borderRadius: 10, padding: "11px 14px", flex: 1 }}>
            <p style={{ fontSize: "0.8rem", color: C.textMuted, fontFamily: fonts.body }}>
              {i === 0 ? "1 ⭐ · 3 liked · 2 maybe · 4 passed" : "1 ⭐ · 2 liked · 1 maybe · 3 passed"}
            </p>
          </div>
        </div>
      ))}

      {/* Collaboration */}
      {!showCollab ? (
        <button onClick={() => setShowCollab(true)} style={{
          width: "100%", background: C.surface, border: `1px solid ${C.border}`, borderRadius: 12,
          padding: "14px 18px", marginTop: 8, marginBottom: 12, cursor: "pointer",
          display: "flex", alignItems: "center", gap: 10, textAlign: "left",
        }}>
          <span style={{ fontSize: "1.1rem" }}>👥</span>
          <div>
            <p style={{ fontSize: "0.85rem", fontWeight: 600, color: C.text, fontFamily: fonts.body }}>Share for comparison</p>
            <p style={{ fontSize: "0.72rem", color: C.textDim, fontFamily: fonts.body }}>Let someone else swipe on the same cards, then compare matches</p>
          </div>
        </button>
      ) : (
        <Panel style={{ marginTop: 8, marginBottom: 12 }}>
          <Label>👥 Collaborative link</Label>
          <div style={{
            background: "rgba(0,0,0,0.3)", border: `1px solid ${C.border}`, borderRadius: 8,
            padding: "10px 14px", marginBottom: 10, display: "flex", alignItems: "center", justifyContent: "space-between",
          }}>
            <code style={{ fontSize: "0.75rem", color: C.accent, fontFamily: fonts.body }}>http://localhost:8080/collab/a8f3k2...</code>
            <button style={{ background: C.surface, border: `1px solid ${C.border}`, borderRadius: 6, padding: "4px 10px", color: C.textMuted, fontSize: "0.7rem", fontFamily: fonts.body, cursor: "pointer" }}>Copy</button>
          </div>
          <p style={{ fontSize: "0.72rem", color: C.textDim, fontFamily: fonts.body }}>Anyone on your network with this link can swipe independently on the same cards</p>
        </Panel>
      )}

      {session.status === "active" && (
        <Btn primary onClick={onContinue} style={{ width: "100%", marginTop: 4 }}>Continue Swiping →</Btn>
      )}
    </PageWrap>
  );
}

// Comparison View (Demo)
function ComparisonScreen({ onBack }) {
  const matches = [
    { title: "Photography Workshop Day", a: "super_liked", b: "super_liked", level: "⭐ Perfect Match" },
    { title: "Cotswolds Weekend Away", a: "super_liked", b: "liked", level: "💚 Strong Match" },
    { title: "Personalised Recipe Book", a: "liked", b: "liked", level: "💚 Match" },
  ];
  const conflicts = [
    { title: "Custom Spotify Plaque", a: "liked", b: "disliked" },
    { title: "Indoor Smart Herb Garden", a: "disliked", b: "liked" },
  ];

  return (
    <PageWrap>
      <BackLink onClick={onBack} label="← Back" />
      <div style={{ textAlign: "center", margin: "18px 0 22px" }}>
        <h2 style={{ fontSize: "1.3rem", fontWeight: 700, color: C.text, fontFamily: fonts.display, marginBottom: 6 }}>Comparison: Sam & Jess</h2>
        <p style={{ color: C.textMuted, fontSize: "0.83rem", fontFamily: fonts.body }}>{matches.length} matches · {conflicts.length} conflicts</p>
      </div>

      <Label color={C.like}>Matches</Label>
      {matches.map((m, i) => (
        <div key={i} style={{ background: C.likeBg, border: `1px solid ${C.likeBorder}`, borderRadius: 10, padding: "12px 14px", marginBottom: 8 }}>
          <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
            <span style={{ fontWeight: 600, color: C.text, fontSize: "0.86rem", fontFamily: fonts.body }}>{m.title}</span>
            <Badge color={m.level.includes("Perfect") ? C.superLike : C.like} bg={m.level.includes("Perfect") ? C.superLikeBg : C.likeBg} border={m.level.includes("Perfect") ? C.superLikeBorder : C.likeBorder}>{m.level}</Badge>
          </div>
        </div>
      ))}

      <div style={{ marginTop: 16 }}>
        <Label color={C.dislike}>⚡ Conflicts</Label>
        {conflicts.map((c, i) => (
          <div key={i} style={{ background: "rgba(255,255,255,0.02)", border: `1px solid ${C.border}`, borderRadius: 10, padding: "12px 14px", marginBottom: 8 }}>
            <span style={{ fontWeight: 600, color: C.text, fontSize: "0.86rem", fontFamily: fonts.body }}>{c.title}</span>
            <div style={{ display: "flex", gap: 8, marginTop: 6 }}>
              <Badge color={c.a === "liked" ? C.like : C.dislike} bg={c.a === "liked" ? C.likeBg : C.dislikeBg} border={c.a === "liked" ? C.likeBorder : C.dislikeBorder}>Sam: {c.a === "liked" ? "👍" : "👎"}</Badge>
              <Badge color={c.b === "liked" ? C.like : C.dislike} bg={c.b === "liked" ? C.likeBg : C.dislikeBg} border={c.b === "liked" ? C.likeBorder : C.dislikeBorder}>Jess: {c.b === "liked" ? "👍" : "👎"}</Badge>
            </div>
          </div>
        ))}
      </div>
    </PageWrap>
  );
}

// ─── Main App Controller ─────────────────────────────────────────
const S = { DASH: 0, PROMPT: 1, LOADING: 2, SWIPE: 3, SUMMARY: 4, DONE: 5, DETAIL: 6, COMPARE: 7 };

export default function SwipeDecideApp() {
  const [screen, setScreen] = useState(S.DASH);
  const [sessions] = useState(DEMO_SESSIONS);
  const [selectedSession, setSelectedSession] = useState(null);
  const [cards, setCards] = useState([]);
  const [idx, setIdx] = useState(0);
  const [superLiked, setSuperLiked] = useState([]);
  const [liked, setLiked] = useState([]);
  const [disliked, setDisliked] = useState([]);
  const [maybe, setMaybe] = useState([]);
  const [allItems, setAllItems] = useState([]);
  const [round, setRound] = useState(1);
  const [lastSwiped, setLastSwiped] = useState(null);
  const [showReasons, setShowReasons] = useState(false);
  const [toast, setToast] = useState(null);

  const startSession = () => {
    setScreen(S.LOADING);
    setTimeout(() => {
      setCards(SAMPLE_CARDS.map((c, i) => ({ ...c, id: `r1-${i}`, carriedForward: false, seenCount: 0 })));
      setIdx(0); setSuperLiked([]); setLiked([]); setDisliked([]); setMaybe([]); setRound(1);
      setScreen(S.SWIPE);
    }, 1800);
  };

  const handleSwipe = (decision) => {
    const card = cards[idx];
    const cardWithMeta = { ...card, swipeStatus: decision };
    setLastSwiped({ card: cardWithMeta, index: idx, decision });
    setShowReasons(false);

    if (decision === "super_liked") setSuperLiked(p => [...p, cardWithMeta]);
    else if (decision === "liked") setLiked(p => [...p, cardWithMeta]);
    else if (decision === "disliked") { setDisliked(p => [...p, cardWithMeta]); setShowReasons(true); }
    else if (decision === "maybe") setMaybe(p => [...p, cardWithMeta]);

    if (idx + 1 >= cards.length) setTimeout(() => { setShowReasons(false); setScreen(S.SUMMARY); }, 320);
    else setTimeout(() => setIdx(p => p + 1), 320);
  };

  const handleReasonSelect = (reason) => {
    if (lastSwiped && lastSwiped.decision === "disliked") {
      setDisliked(p => p.map(c => c.id === lastSwiped.card.id ? { ...c, dislikeReason: reason } : c));
    }
    setShowReasons(false);
  };

  const handleUndo = () => {
    if (!lastSwiped) return;
    const { card, decision } = lastSwiped;
    if (decision === "super_liked") setSuperLiked(p => p.filter(c => c.id !== card.id));
    else if (decision === "liked") setLiked(p => p.filter(c => c.id !== card.id));
    else if (decision === "disliked") setDisliked(p => p.filter(c => c.id !== card.id));
    else if (decision === "maybe") setMaybe(p => p.filter(c => c.id !== card.id));
    setIdx(p => p - 1); setLastSwiped(null); setShowReasons(false);
  };

  const handleRefine = () => {
    setAllItems(p => [...p, ...superLiked.map(c => ({ ...c, swipeStatus: "super_liked" })), ...liked.map(c => ({ ...c, swipeStatus: "liked" }))]);
    setScreen(S.LOADING);
    setTimeout(() => {
      const carried = maybe.map((c, i) => ({ ...c, id: `r${round + 1}-cf-${i}`, carriedForward: true, seenCount: (c.seenCount || 0) + 1 }));
      const fresh = REFINED_CARDS.map((c, i) => ({ ...c, id: `r${round + 1}-${i}`, carriedForward: false, seenCount: 0 }));
      setCards([...carried, ...fresh].sort(() => Math.random() - 0.5));
      setIdx(0); setSuperLiked([]); setLiked([]); setDisliked([]); setMaybe([]); setRound(r => r + 1);
      setScreen(S.SWIPE);
    }, 1500);
  };

  const handleDone = () => {
    const final = [
      ...allItems,
      ...superLiked.map(c => ({ ...c, swipeStatus: "super_liked" })),
      ...liked.map(c => ({ ...c, swipeStatus: "liked" })),
      ...maybe.map(c => ({ ...c, swipeStatus: "maybe" })),
    ];
    setAllItems(final);
    setScreen(S.DONE);
  };

  const handleExport = (type) => {
    if (type.includes("clipboard")) {
      const text = allItems.filter(c => ["super_liked", "liked"].includes(c.swipeStatus))
        .map((c, i) => `${i + 1}. ${c.title} — ${c.description}`).join("\n");
      navigator.clipboard?.writeText(text);
      setToast("Copied to clipboard ✓");
    } else { setToast(`${type.includes("PDF") ? "PDF" : "Share link"} — generated in the full app`); }
  };

  const resetNew = () => { setAllItems([]); setRound(1); setScreen(S.PROMPT); };

  return (
    <div style={{ minHeight: "100vh", background: `linear-gradient(180deg, ${C.bg} 0%, ${C.bgAlt} 100%)`, color: C.text }}>
      <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet" />

      {screen === S.DASH && <DashboardScreen sessions={sessions} onNew={() => setScreen(S.PROMPT)} onSelect={s => { setSelectedSession(s); setScreen(S.DETAIL); }} />}
      {screen === S.PROMPT && <PromptScreen onSubmit={startSession} onBack={() => setScreen(S.DASH)} />}
      {screen === S.LOADING && <LoadingScreen />}
      {screen === S.SWIPE && <SwipeScreen cards={cards} round={round} currentIndex={idx} totalInRound={cards.length}
        onSwipe={handleSwipe} onUndo={handleUndo} canUndo={!!lastSwiped}
        showReasons={showReasons} onReasonSelect={handleReasonSelect} onReasonDismiss={() => setShowReasons(false)} />}
      {screen === S.SUMMARY && <SummaryScreen superLiked={superLiked} liked={liked} disliked={disliked} maybe={maybe}
        round={round} onRefine={handleRefine} onDone={handleDone} />}
      {screen === S.DONE && <DoneScreen allItems={allItems} onExport={handleExport} onNew={resetNew} onDashboard={() => setScreen(S.DASH)} />}
      {screen === S.DETAIL && selectedSession && <SessionDetailScreen session={selectedSession} onBack={() => setScreen(S.DASH)} onContinue={startSession} />}
      {screen === S.COMPARE && <ComparisonScreen onBack={() => setScreen(S.DETAIL)} />}

      {toast && <Toast message={toast} onDismiss={() => setToast(null)} />}
    </div>
  );
}

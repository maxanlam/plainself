(() => {
  const root = document.getElementById("sunpath");
  if (!root) return;

  const NS = "http://www.w3.org/2000/svg";

  const W = 1440;
  const H = 570;
  const PAD_L = 60;   // room for y-axis numbers
  const PAD_R = 50;
  const TOP_Y = 50;
  const BASE_Y = 520;
  const MAX_GHI = 1000;
  const DAYS_MAX = 14;
  const TIME_ZONE = "Europe/Berlin";

  const THRESHOLDS = {
    optimal: 700,
    green: 400,
    yellow: 150
  };

  // Matches timestamps that carry an explicit timezone (Z, +01:00, -0500 ...)
  const HAS_TZ = /(Z|[+-]\d{2}:?\d{2})$/i;

  let serverNow = new Date();

  function getTimeParts(date) {
    const parts = new Intl.DateTimeFormat("en-GB", {
      timeZone: TIME_ZONE,
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit",
      hourCycle: "h23"
    }).formatToParts(date);

    return Object.fromEntries(
      parts.map(part => [part.type, part.value])
    );
  }

  function localDate(date) {
    const p = getTimeParts(date);
    return `${p.year}-${p.month}-${p.day}`;
  }

  function serverTimeLabel(date) {
    return new Intl.DateTimeFormat("en-GB", {
      timeZone: TIME_ZONE,
      hour: "2-digit",
      minute: "2-digit",
      hourCycle: "h23"
    }).format(date);
  }

  function currentHour(date) {
    const p = getTimeParts(date);
    return Number(p.hour) + Number(p.minute) / 60;
  }

  // Hour of day for a data timestamp. Timestamps without a timezone are
  // already local, so read them straight from the string.
  function hourOf(time) {
    if (typeof time === "string" && !HAS_TZ.test(time)) {
      const [h, m = "0", s = "0"] = time.split("T")[1].split(":");
      return Number(h) + Number(m) / 60 + parseFloat(s) / 3600;
    }

    const p = getTimeParts(new Date(time));
    return Number(p.hour) + Number(p.minute) / 60 + Number(p.second) / 3600;
  }

  // Calendar day (YYYY-MM-DD) for a data timestamp, same logic as hourOf.
  function dayOf(time) {
    if (typeof time === "string" && !HAS_TZ.test(time)) {
      return time.split("T")[0];
    }
    return localDate(new Date(time));
  }

  function x(hour) {
    return PAD_L + (hour / 24) * (W - PAD_L - PAD_R);
  }

  function y(ghi) {
    return BASE_Y -
      (Math.max(0, Math.min(MAX_GHI, Number(ghi) || 0)) / MAX_GHI) *
      (BASE_Y - TOP_Y);
  }

  function tier(ghi) {
    if (ghi >= THRESHOLDS.optimal) return "optimal";
    if (ghi >= THRESHOLDS.green) return "green";
    if (ghi >= THRESHOLDS.yellow) return "yellow";
    return "red";
  }

  function svgElement(tag, attributes = {}) {
    const el = document.createElementNS(NS, tag);

    Object.entries(attributes).forEach(([key, value]) => {
      el.setAttribute(key, value);
    });

    return el;
  }

  function addText(parent, text, attributes = {}) {
    const el = svgElement("text", attributes);
    el.textContent = text;
    parent.appendChild(el);
    return el;
  }

  // GRAPH AXES
  function drawAxes(svg) {
    const axes = svgElement("g", { class: "axes" });

    for (let value = 0; value <= MAX_GHI; value += 200) {
      const lineY = y(value);

      axes.appendChild(svgElement("line", {
        x1: PAD_L,
        x2: W - PAD_R,
        y1: lineY,
        y2: lineY,
        class: "grid-line",
        stroke: "currentColor",
        "stroke-width": 1,
        "stroke-opacity": 0.2,
        "stroke-dasharray": "2 4"
      }));

      addText(axes, value, {
        x: PAD_L - 14,
        y: lineY + 5,
        "text-anchor": "end",
        class: "axis-label",
        style: "transform:none"
      });
    }

    for (let hour = 0; hour <= 24; hour += 6) {
      const position = x(hour);

      axes.appendChild(svgElement("line", {
        x1: position,
        x2: position,
        y1: TOP_Y,
        y2: BASE_Y,
        class: "grid-line",
        stroke: "currentColor",
        "stroke-width": 1,
        "stroke-opacity": 0.2,
        "stroke-dasharray": "2 4"
      }));

      addText(axes, `${String(hour).padStart(2, "0")}:00`, {
        x: position,
        y: BASE_Y + 28,
        "text-anchor": "middle",
        class: "axis-label",
        style: "transform:none"
      });
    }

    addText(axes, "W/m²", {
      x: PAD_L - 14,
      y: TOP_Y - 22,
      "text-anchor": "end",
      class: "axis-title",
      fill: "currentColor",
      style: "transform:none"
    });

    svg.appendChild(axes);
  }

  // READ HOURLY RADIATION VALUES
  function getPoints(day) {
    const records = day.hourly_radiation || [];

    const points = records
      .filter(record =>
        record.time != null &&
        record.ghi != null &&
        Number.isFinite(Number(record.ghi))
      )
      .map(record => ({
        time: record.time,
        hour: hourOf(record.time),
        ghi: Number(record.ghi)
      }))
      .filter(point => point.hour >= 0 && point.hour <= 24)
      .sort((a, b) => a.hour - b.hour);

    if (!points.length) return [];

    // Extend to 00:00 using the first available reading
    if (points[0].hour > 0) {
      points.unshift({
        hour: 0,
        ghi: points[0].ghi,
        time: points[0].time
      });
    }

    // Extend to 24:00 using the last available reading
    if (points[points.length - 1].hour < 24) {
      const last = points[points.length - 1];

      points.push({
        hour: 24,
        ghi: last.ghi,
        time: last.time
      });
    }

    return points;
  }

  // DRAW INDIVIDUALLY COLOURED HOURLY SEGMENTS
  function drawColouredSegments(svg, points, extraClass = "") {
    if (points.length < 2) return;

    const group = svgElement("g", {
      class: extraClass
    });

    for (let i = 0; i < points.length - 1; i++) {
      const a = points[i];
      const b = points[i + 1];

      const averageGhi = (a.ghi + b.ghi) / 2;
      const mode = tier(averageGhi);

      const path = svgElement("path", {
        d: `M ${x(a.hour)} ${y(a.ghi)} L ${x(b.hour)} ${y(b.ghi)}`,
        class: `arc ${mode} ${extraClass}`
      });

      const title = svgElement("title");
      title.textContent =
        `${Math.round(averageGhi)} W/m² — ${mode}`;

      path.appendChild(title);
      group.appendChild(path);
    }

    svg.appendChild(group);
  }

  // FIND CURRENT POSITION ON TODAY'S CURVE
  function currentPosition(points, now) {
    if (!points.length) return null;

    const hour = currentHour(now);

    if (hour < points[0].hour) return null;

    for (let i = 0; i < points.length - 1; i++) {
      const a = points[i];
      const b = points[i + 1];

      if (hour >= a.hour && hour <= b.hour) {
        const ratio = (hour - a.hour) / (b.hour - a.hour || 1);

        return {
          hour,
          ghi: a.ghi + (b.ghi - a.ghi) * ratio
        };
      }
    }

    if (hour >= points[points.length - 1].hour) {
      return points[points.length - 1];
    }

    return null;
  }

  // ONLY DRAW TODAY'S CURVE UP TO THE CURRENT TIME
  function pointsUntilNow(points, now) {
    const position = currentPosition(points, now);

    if (!position) return [];

    const visiblePoints = points.filter(
      point => point.hour < position.hour
    );

    visiblePoints.push(position);

    return visiblePoints;
  }

  // CURRENT-TIME FLAG AND MARKER
  function drawFlag(svg, points, now) {
    const position = currentPosition(points, now);
    if (!position) return;

    const positionX = x(position.hour);
    const positionY = y(position.ghi);

    const marker = svgElement("g", { class: "now" });

    marker.appendChild(svgElement("line", {
      x1: positionX,
      x2: positionX,
      y1: TOP_Y,
      y2: BASE_Y,
      class: "now-line"
    }));

    marker.appendChild(svgElement("circle", {
      cx: positionX,
      cy: positionY,
      r: 6,
      class: "now-point"
    }));

   addText(
  marker,
  ` ${Math.round(position.ghi)} W/m² | ${serverTimeLabel(now)}`,
  {
    x: positionX,
    y: TOP_Y - 12,
    "text-anchor": "middle",
    class: "now-label",
    style: "fill:currentColor;stroke:none"
  }
);

    svg.appendChild(marker);
  }

  function draw(data) {
    root.innerHTML = "";

    const svg = svgElement("svg", {
      viewBox: `0 0 ${W} ${H}`,
      class: "sunpath-graph",
      role: "img",
      "aria-label": "Hourly solar radiation graph"
    });

    drawAxes(svg);

    const today = localDate(serverNow);

    const days = data.filter(day => getPoints(day).length > 0);

    const historicalDays = days
      .filter(day => {
        const points = getPoints(day);
        return dayOf(points[0].time) !== today;
      })
      .slice(-DAYS_MAX);

    const todayData = days.find(day => {
      const points = getPoints(day);
      return dayOf(points[0].time) === today;
    });

    // HISTORICAL DAYS: COMPLETE CURVES
    historicalDays.forEach(day => {
      drawColouredSegments(
        svg,
        getPoints(day),
        "historical"
      );
    });

    // TODAY: ONLY DRAW THE PASSED PART OF THE CURVE
    if (todayData) {
      const todayPoints = getPoints(todayData);

      const visibleTodayPoints = pointsUntilNow(
        todayPoints,
        serverNow
      );

      drawColouredSegments(
        svg,
        visibleTodayPoints,
        "today"
      );

      drawFlag(svg, todayPoints, serverNow);
    }

    root.appendChild(svg);
  }

  async function load() {
    try {
      const [historyResponse, todayResponse] = await Promise.all([
        fetch("./sun_history.json", { cache: "no-store" }),
        fetch("./sun_today.json", { cache: "no-store" })
      ]);

      if (!historyResponse.ok || !todayResponse.ok) {
        throw new Error("Could not load solar radiation data.");
      }

      const history = await historyResponse.json();
      const todayData = await todayResponse.json();

      const serverDate = todayResponse.headers.get("Date");

      serverNow = serverDate
        ? new Date(serverDate)
        : new Date();

      const today = localDate(serverNow);

      const historyDays = Array.isArray(history)
        ? history
        : history.days || [];

      const allDays = historyDays.filter(day => {
        const points = getPoints(day);

        return !points.length ||
          dayOf(points[0].time) !== today;
      });

      allDays.push(todayData);

      allDays.sort((a, b) => {
        const aPoints = getPoints(a);
        const bPoints = getPoints(b);

        if (!aPoints.length || !bPoints.length) return 0;

        return dayOf(aPoints[0].time).localeCompare(dayOf(bPoints[0].time));
      });

      draw(allDays.slice(-DAYS_MAX - 1));

    } catch (error) {
      console.error("Sunpath error:", error);
    }
  }

  load();
  setInterval(load, 60000);
})();
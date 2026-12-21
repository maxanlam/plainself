
/*
 * Calculates the sun's current compass direction using latitude
 * and longitude.
 *
 * Latitude and longitude are stored in sun_today.json, a file
 * updated daily by a server-side Python script running on a
 * Raspberry Pi 3.
 *
 * SunCalc calculates the sun's position based on the current
 * date, time and geographical coordinates.
 *
 * SunCalc returns the azimuth in radians, measured from south
 * towards west. The azimuth is converted into degrees clockwise
 * from north to obtain a standard compass bearing.
 *
 * The bearing is then matched to the nearest of sixteen compass
 * directions (N, NNE, NE, ENE, E, ESE, SE, SSE, S, SSW, SW,
 * WSW, W, WNW, NW or NNW).
 *
 * The calculated bearing is displayed in the #azimuth span,
 * including three decimal places.
 *
 * The sun's position is recalculated every minute using the
 * actual current date and time.
 *
 *
 * ============================================================
 * THIRD-PARTY LIBRARY: SunCalc
 * Author: Volodymyr Agafonkin (@mourner)
 * https://github.com/mourner/suncalc
 * ============================================================
 *
 * Copyright (c) 2026, Volodymyr Agafonkin
 * All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or
 * without modification, are permitted provided that the
 * following conditions are met:
 *
 * 1. Redistributions of source code must retain the above
 * copyright notice, this list of conditions and the following
 * disclaimer.
 *
 * 2. Redistributions in binary form must reproduce the above
 * copyright notice, this list of conditions and the following
 * disclaimer in the documentation and/or other materials
 * provided with the distribution.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND
 * CONTRIBUTORS "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES,
 * INCLUDING, BUT NOT LIMITED TO, THE IMPLIED WARRANTIES OF
 * MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
 * DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT HOLDER OR
 * CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
 * BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR
 * SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS
 * INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY,
 * WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING
 * NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF
 * SUCH DAMAGE.
 */


const azimuthDisplay = document.getElementById("azimuth");

if (azimuthDisplay) {

    fetch("./sun_today.json")

        .then(response => {

            if (!response.ok) {
                throw new Error("Could not load sun_today.json");
            }

            return response.json();

        })

        .then(data => {

            const latitude = Number(data.latitude);
            const longitude = Number(data.longitude);

            if (
                !Number.isFinite(latitude) ||
                !Number.isFinite(longitude) ||
                latitude < -90 || latitude > 90 ||
                longitude < -180 || longitude > 180
            ) {
                throw new Error("Invalid coordinates in sun_today.json");
            }



            function getCompassDirection(azimuth) {

                const directions = [
                    "North",
                    "North-North-East",
                    "North-East",
                    "East-North-East",
                    "East",
                    "East-South-East",
                    "South-East",
                    "South-South-East",
                    "South",
                    "South-South-West",
                    "South-West",
                    "West-South-West",
                    "West",
                    "West-North-West",
                    "North-West",
                    "North-North-West"
                ];

                const index = Math.round(
                    (((azimuth % 360) + 360) % 360) / 22.5
                ) % 16;

                return directions[index];
            }


            function updateSunDirection() {

                const position = SunCalc.getPosition(
                    new Date(),
                    latitude,
                    longitude
                );

/* The apparent sunset is not necessarily the same as the geometric horizon crossing...
For a more reliable visibility test, i tried to use a standard apparent sunrise/sunset threshold of approximately -0.833°:*/
                if (position.altitude <= -0.833)  {

                    azimuthDisplay.textContent = "Below horizon";
                    return;

                }


                const azimuth = position.azimuth;


                // Display compass direction and azimuth to 3 decimals
                azimuthDisplay.textContent =
                    `${getCompassDirection(azimuth)} (${azimuth.toFixed(3)}°)`;

            }


            // Initial calculation
            updateSunDirection();


            // Update sun position every minute
            setInterval(updateSunDirection, 60 * 1000);

        })

        .catch(error => {

            console.error("Sun direction:", error);
            azimuthDisplay.textContent = "—";

        });

}

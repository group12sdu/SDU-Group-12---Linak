#include "pico/stdlib.h"

#include "feedback.h"
#include "buzzer.h"
#include "rgb_led.h"

namespace hw = hardware;

namespace {
    bool initialized{false};
}

hw::Feedback::Feedback(){
    if (!initialized){
        hw::Buzzer buzzer;
        hw::rgb_led rgb;

        initialized = true;
    }
}

void hw::Feedback::Good(){
    hw::rgb_led::set_colour(0, 255, 0);
    hw::Buzzer::Good();

    sleep_ms(100);

    hw::rgb_led::set_colour(0, 0, 0);
}

void hw::Feedback::Bad(){
    hw::rgb_led::set_colour(255, 0, 0);
    hw::Buzzer::Bad();

    sleep_ms(300);

    hw::rgb_led::set_colour(0, 0, 0);
}
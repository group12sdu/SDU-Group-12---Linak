#include <cstdint>
#include <iostream>
#include <string>
#include <cmath>
#include <vector>
#include "pico/stdlib.h"
#include "hardware/sync.h"
extern "C"{
#include "./Network/example_http_client_util.h"
}

#include "./Hardware/buzzer.h"
#include "./Hardware/potentiometer.h"
#include "./Hardware/button.h"
#include "./Hardware/display.h"
namespace hw = hardware;
#include "Menu.h"
#include "HerdingMode.h"
namespace sw = software;
#include "./Network/wifi_module.h"
namespace nw = network;

namespace{
    volatile std::uint16_t count{0};
}

sw::Menu::Menu(std::vector<HerdingMode>& options)
    : options_{options}
{
    if (++count > 1){std::cout << "Why are you doing this?\n";}
    hw::Buzzer{};
    hw::Potentiometer{};
    hw::Button{};
    hw::Display{};
    hw::Display::clear();
    hw::Display::show();
    if (options.size() > 16){
        std::cout << "too many options";
        return;
    }
}

std::size_t sw::Menu::GetSelection() const{
    float slice = 256 / (options_.size()-1);
    return static_cast<size_t>(round((hw::Potentiometer::Read() >> 4)/slice));
}

void sw::Menu::HighlightSelection(std::uint32_t column, std::uint32_t page) const{
    hw::Display::highlight_section(column, column+63, page);
}

void sw::Menu::ShowOptions() const{
    hw::Display::clear();
    std::uint32_t column{0};
    std::uint32_t page{0};
    for (std::size_t i{0}; i < options_.size(); ++i){
        page = i/2;
        column = (i%2)*64;

        hw::Display::draw_text(column, page, options_[i].name_);
        if (i == GetSelection()){
            HighlightSelection(column, page);
        }
    }
    if(!hw::Display::show())
    {
        std::cout << "something didn't go through i2c bus\n";
        hw::Buzzer::Bad();
    }
}

void sw::Menu::Select(nw::WifiModule& wifi_module) const{
    auto pending_interrupts = save_and_disable_interrupts();
    const std::size_t selection{GetSelection()};
    if (wifi_module.CheckConnection()){
        hw::Buzzer::Good();
        EXAMPLE_HTTP_REQUEST_T request = options_[selection].request_;
        if(wifi_module.SendRequest(request)){
            sleep_ms(50);
            hw::Buzzer::Good();
        }
        else{hw::Buzzer::Bad();}
    }
    else{hw::Buzzer::Bad();}
    restore_interrupts(pending_interrupts);
    return;
}